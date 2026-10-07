<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\ScheduledTask;

use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentOrchestrator;
use NetInventors\PayoneCommercePlatform\Integration\Persistence\TransactionStore;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskHandler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler(handles: SyncPaymentsTask::class)]
final class SyncPaymentsTaskHandler extends ScheduledTaskHandler
{
    /** @param EntityRepository<\Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTaskCollection> $scheduledTasks */
    public function __construct(
        EntityRepository $scheduledTasks,
        private readonly LoggerInterface $logger,
        private readonly TransactionStore $store,
        private readonly PaymentOrchestrator $payments,
        private readonly \NetInventors\PayoneCommercePlatform\Integration\Aftersales\AftersalesQueue $aftersales,
    ) {
        parent::__construct($scheduledTasks, $logger);
    }

    #[\Override]
    public function run(): void
    {
        $deadline = hrtime(true) + 45000000000;
        $this->aftersales->run($deadline);

        foreach ($this->store->due(10) as $record) {
            if (hrtime(true) >= $deadline) {
                break;
            }

            try {
                $this->payments->refresh($record['order_transaction_id'], Context::createCLIContext());
            } catch (\Throwable $error) {
                if (409 === $error->getCode()) {
                    continue;
                }
                $attempts = min(16, $record['sync_attempts'] + 1);
                $seconds  = min(3600, 30 * (1 << min(7, $attempts)));
                $this->store->update(
                    $record['order_transaction_id'],
                    [
                        'sync_attempts' => $attempts,
                        'next_sync_at'  => (new \DateTimeImmutable('+' . $seconds . ' seconds', new \DateTimeZone('UTC')))->format('Y-m-d H:i:s.v'),
                    ],
                );
                $this->logger->error(
                    'PAYONE reconciliation deferred.',
                    [
                        'type'            => 'status_sync',
                        'order_id'        => $record['order_id'],
                        'attempt'         => $attempts,
                        'exception_class' => $error::class,
                    ],
                );
            }
        }
    }
}
