<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Integration\PaymentFlow;

use Shopware\Core\Framework\Uuid\Uuid;

trait LoggingFlowTests
{
    public function testDatabaseLogsKeepOperationalIdsAndRemoveSecrets(): void
    {
        $handler = new \NetInventors\PayoneCommercePlatform\Monolog\DatabaseHandler(
            $this->requests,
            $this->db,
            $this->config,
            \NetInventors\PayoneCommercePlatform\Tests\Unit\JsonSerializerFactory::create(),
            new \NetInventors\PayoneCommercePlatform\Integration\Security\SensitiveDataSanitizer(),
        );
        $handler->handle(
            new \Monolog\LogRecord(
                new \DateTimeImmutable(),
                'pcp',
                \Monolog\Level::Info,
                'PAYONE operation checked.',
                [
                    'type'              => 'webhook',
                    'order_id'          => self::ORDER,
                    'payment_method_id' => self::METHOD,
                    'environment'       => 'test',
                    'apiSecret'         => self::SECRET,
                    'iban'              => 'DE89370400440532013000',
                    'walletToken'       => 'do-not-log-wallet',
                    'returnReason'      => 'private-customer-reason',
                ],
                ['password' => 'do-not-log-password'],
            ),
        );
        $row = $this->db->fetchAssociative('SELECT * FROM payone_commerce_platform_log');
        self::assertSame('webhook', $row['type']);
        self::assertSame(self::ORDER, Uuid::fromBytesToHex($row['order_id']));
        self::assertSame(self::METHOD, Uuid::fromBytesToHex($row['payment_method_id']));
        $json = $row['context'] . $row['extra'];

        foreach ([
            self::SECRET,
            'DE89370400440532013000',
            'do-not-log-wallet',
            'private-customer-reason',
            'do-not-log-password',
        ] as $secret) {
            self::assertStringNotContainsString($secret, $json);
        }
    }
}
