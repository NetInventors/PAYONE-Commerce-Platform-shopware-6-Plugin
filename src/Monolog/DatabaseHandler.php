<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Monolog;

use Doctrine\DBAL\Connection;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;
use NetInventors\PayoneCommercePlatform\Integration\Security\SensitiveDataSanitizer;
use NetInventors\PayoneCommercePlatform\Integration\Serialization\JsonSerializer;
use NetInventors\PayoneCommercePlatform\Service\PluginConfigFactory;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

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
        private readonly JsonSerializer $json,
        private readonly SensitiveDataSanitizer $sanitizer,
        int|string|Level $level = Level::Debug,
        bool $bubble = true,
    ) {
        $this->processId = Uuid::randomHex();
        parent::__construct($level, $bubble);
    }

    #[\Override]
    protected function write(LogRecord $record): void
    {
        try {
            $this->persist($record);
        } catch (\Throwable) {
            // A failure to log must never break the code path that triggered the log call.
        }
    }

    /**
     * @psalm-suppress InternalClass
     */
    private function persist(LogRecord $record): void
    {
        $context     = $this->sanitizer->sanitizeArray($record->context);
        $mainRequest = $this->requestStack->getMainRequest();
        /** @var ?string $salesChannelId */
        $salesChannelId = null;

        if ($mainRequest instanceof Request) {
            $salesChannelId = (string) $mainRequest->attributes->get('sw-sales-channel-id');

            if (!Uuid::isValid($salesChannelId)) {
                $salesChannelId = null;
            }
        }

        if (isset($context['sales_channel_id']) && is_string($context['sales_channel_id'])
            && Uuid::isValid($context['sales_channel_id'])) {
            $salesChannelId = $context['sales_channel_id'];
        }
        $pluginConfig = $this->configFactory->create($salesChannelId);

        if ($record->level->value < $pluginConfig->getMinimumLogLevel()) {
            return;
        }
        $paymentMethodId = null;

        if (isset($context['payment_method_id']) && is_string($context['payment_method_id'])
            && Uuid::isValid($context['payment_method_id'])) {
            $paymentMethodId = Uuid::fromHexToBytes($context['payment_method_id']);
        }
        $orderId        = null;
        $orderVersionId = null;

        if (isset($context['order_id']) && is_string($context['order_id'])
            && Uuid::isValid($context['order_id'])) {
            $orderId        = Uuid::fromHexToBytes($context['order_id']);
            $orderVersionId = Uuid::fromHexToBytes(
                isset($context['order_version_id']) && is_string($context['order_version_id'])
                    && Uuid::isValid($context['order_version_id']) ? $context['order_version_id'] : Defaults::LIVE_VERSION,
            );
        }
        $channel = $record->channel;

        if (isset($context['channel']) && is_string($context['channel'])) {
            $channel = $context['channel'];
        }
        $environment = null;

        if (isset($context['environment']) && is_string($context['environment'])) {
            $environment = $context['environment'];
        }
        $envelope = [
            'id'                => Uuid::randomBytes(),
            'message'           => mb_substr(
                $this->sanitizer->sanitizeString($record->message),
                0,
                255,
            ),
            'type'              => in_array(
                $context['type'] ?? '',
                [
                    'api_request',
                    'webhook',
                    'status_sync',
                    'aftersales',
                    'configuration',
                ],
                true,
            ) ? $context['type'] : 'general',
            'level'             => $record->level->value,
            'channel'           => $channel,
            'environment'       => $environment,
            'context'           => $this->json->encode($context),
            'extra'             => $this->json->encode($this->sanitizer->sanitizeArray($record->extra)),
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
            // The first attempt can fail for reasons unrelated to context/extra, e.g. an FK
            // violation on payment_method_id/order_id logged before the referenced row is
            // committed. The retry therefore strips every nullable/constrained column instead
            // of repeating the same values, keeping only the columns with no FK or JSON check.
            // A failure here propagates to write()'s catch-all — there is no third attempt.
            $this->connection->insert(
                'payone_commerce_platform_log',
                [
                    'id'                => $envelope['id'],
                    'message'           => $envelope['message'],
                    'type'              => $envelope['type'],
                    'level'             => $envelope['level'],
                    'channel'           => $envelope['channel'],
                    'environment'       => $envelope['environment'],
                    'context'           => '{}',
                    'extra'             => '{}',
                    'payment_method_id' => null,
                    'order_id'          => null,
                    'order_version_id'  => null,
                    'process_id'        => $envelope['process_id'],
                    'updated_at'        => null,
                    'created_at'        => $envelope['created_at'],
                ],
            );
        }
    }
}
