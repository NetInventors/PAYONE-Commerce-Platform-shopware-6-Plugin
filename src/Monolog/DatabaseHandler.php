<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Monolog;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;
use NetInventors\PayoneCommercePlatform\Service\PluginConfigFactory;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Serializer\Exception\ExceptionInterface;

final class DatabaseHandler extends AbstractProcessingHandler
{
    private readonly string $processId;

    /**
     * @psalm-suppress ArgumentTypeCoercion
     */
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly Connection $connection,
        private readonly PluginConfigFactory $configFactory,
        int|string|Level $level = Level::Debug,
        bool $bubble = true,
    ) {
        $this->processId = Uuid::randomHex();

        parent::__construct($level, $bubble);
    }

    /**
     * @throws ExceptionInterface|\JsonException|Exception
     * @psalm-suppress InternalClass
     */
    #[\Override]
    protected function write(LogRecord $record): void
    {
        $context     = $record->context;
        $mainRequest = $this->requestStack->getMainRequest();

        /** @var ?string $salesChannelId */
        $salesChannelId = null;
        if ($mainRequest instanceof Request) {
            $salesChannelId = (string) $mainRequest->attributes->get('sw-sales-channel-id');
            if ('' === $salesChannelId) {
                $salesChannelId = null;
            }
        }

        $pluginConfig = $this->configFactory->create($salesChannelId);
        if ($this->level < $pluginConfig->getMinimumLogLevel()) {
            return;
        }

        $paymentMethodId = null;
        if (isset($context['payment_method_id']) && is_string($context['payment_method_id'])) {
            $paymentMethodId = Uuid::fromHexToBytes($context['payment_method_id']);
        }

        $orderId        = null;
        $orderVersionId = null;
        if (isset($context['order_id']) && is_string($context['order_id'])) {
            $orderId        = Uuid::fromHexToBytes($context['order_id']);
            $orderVersionId = Uuid::fromHexToBytes(
                isset($context['order_version_id']) && is_string($context['order_version_id'])
                    ? $context['order_version_id']
                    : Defaults::LIVE_VERSION,
            );
        }

        $channel = $record->channel;
        if (isset($context['channel']) && is_string($context['channel'])) {
            $channel = $context['channel'];
        }

        $envelope = [
            'id'                => Uuid::randomBytes(),
            'message'           => $record->message,
            'level'             => $record->level->value,
            'channel'           => $channel,
            'context'           => json_encode($record->context, JSON_THROW_ON_ERROR),
            'extra'             => json_encode($record->extra, JSON_THROW_ON_ERROR),
            'payment_method_id' => $paymentMethodId,
            'order_id'          => $orderId,
            'order_version_id'  => $orderVersionId,
            'process_id'        => $this->processId,
            'updated_at'        => null,
            'created_at'        => (new \DateTime())->format(Defaults::STORAGE_DATE_TIME_FORMAT),
        ];

        try {
            $this->connection->insert('payone_commerce_platform_log', $envelope);
        } catch (\Throwable) {
            $envelope['context'] = '{}';
            $envelope['extra']   = '{}';

            $this->connection->insert('payone_commerce_platform_log', $envelope);
        }
    }
}
