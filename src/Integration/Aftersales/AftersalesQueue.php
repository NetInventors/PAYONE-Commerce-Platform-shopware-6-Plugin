<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Integration\Aftersales;

use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentOrchestrator;
use PayoneCommercePlatform\Shopware6\Integration\Persistence\AftersalesQueueStore;
use PayoneCommercePlatform\Shopware6\Integration\Persistence\OperationStore;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;

final readonly class AftersalesQueue
{
    public function __construct(
        private AftersalesQueueStore $queue,
        private OperationStore $operations,
        private AftersalesService $aftersales,
        private PaymentOrchestrator $payments,
        private LoggerInterface $logger,
    ) {
    }

    public function run(int|null $deadline = null): void
    {
        $deadline ??= hrtime(true) + 45000000000;
        $jobs = $this->queue->due();

        foreach ($jobs as $job) {
            if (hrtime(true) >= $deadline) {
                break;
            }
            $id               = $job['order_transaction_id'];
            $jobId            = $job['id'];
            $action           = $job['operation'];
            $previousAttempts = $job['attempts'];

            try {
                if ($this->queue->cancelsAfterReviewedCapture($jobId)) {
                    $this->queue->update($jobId, [ 'state' => 'review' ]);
                    $this->logger->warning(
                        'Automatic PAYONE cancellation needs a review because an earlier capture does.',
                        [ 'type' => 'aftersales', 'transaction_id' => $id, 'operation_id' => $jobId ],
                    );

                    continue;
                }
                $record    = $this->payments->refresh($id, Context::createCLIContext());
                $operation = $this->operations->get($jobId);

                if (null !== $operation) {
                    if ('completed' === $operation['state']) {
                        $this->queue->update($jobId, [ 'state' => 'completed' ]);

                        continue;
                    }

                    if ('rejected' === $operation['state']) {
                        $this->queue->update($jobId, [ 'state' => 'review' ]);

                        continue;
                    }

                    // The original quantities/hash remain frozen even when a partial capture
                    // changes which cart quantities are eligible. Never create another POST.
                    throw new \RuntimeException('Automatic aftersales outcome requires reconciliation.', 409);
                }
                $selection = ItemSelection::fromArray($job['selection']);

                if ('execution' === $record['payment_flow']) {
                    if ('refund' !== $action || [] !== $selection) {
                        throw new \RuntimeException('Payment Execution aftersales requires manual review.');
                    }
                    $this->aftersales->execute(
                        $id,
                        'refund',
                        $jobId,
                        [],
                        false,
                        'Customer return',
                        Context::createCLIContext(),
                    );
                    $this->queue->update($jobId, [ 'state' => 'completed' ]);

                    continue;
                }
                $eligible = [];

                foreach ($record['snapshot']['items'] ?? [] as $item) {
                    $available = 0;

                    foreach ($item['statuses'] as $status) {
                        if (('refund' === $action ? 'DELIVERED' : 'ORDERED') === $status['status']) {
                            $available += $status['quantity'] ?? 0;
                        }
                    }

                    if ($available > 0
                        && ([] === $selection || isset($selection[$item['id']])
                        || str_starts_with($item['id'] ?? '', 'round-') && isset($selection[substr($item['id'], 6)]))) {
                        $eligible[$item['id']] = min($available, $selection[$item['id']] ?? $available);
                    }
                }

                if ([] !== $eligible) {
                    $this->aftersales->execute(
                        $id,
                        $action,
                        $jobId,
                        $eligible,
                        [] === $selection,
                        'CONSUMER_REQUEST',
                        Context::createCLIContext(),
                    );
                }
                $this->queue->update($jobId, [ 'state' => 'completed' ]);
            } catch (\Throwable $error) {
                $attempts = $previousAttempts + 1;
                $this->queue->update(
                    $jobId,
                    [
                        'attempts'        => $attempts,
                        'state'           => $attempts >= 10 ? 'review' : 'pending',
                        'next_attempt_at' => (new \DateTimeImmutable(
                            '+' . min(3600, 60 * (1 << min(6, $attempts))) . ' seconds',
                            new \DateTimeZone('UTC'),
                        ))->format('Y-m-d H:i:s.v'),
                    ],
                );
                $this->logger->error(
                    'Automatic PAYONE aftersales operation deferred.',
                    [
                        'type'            => 'aftersales',
                        'transaction_id'  => $id,
                        'operation_id'    => $jobId,
                        'exception_class' => $error::class,
                        'attempt'         => $attempts,
                    ],
                );
            }
        }
    }
}
