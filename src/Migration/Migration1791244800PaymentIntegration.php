<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

final class Migration1791244800PaymentIntegration extends MigrationStep
{
    #[\Override]
    public function getCreationTimestamp(): int
    {
        return 1791244800;
    }

    #[\Override]
    public function update(Connection $connection): void
    {
        $connection->executeStatement(
            <<<'SQL'
            CREATE TABLE IF NOT EXISTS `payone_commerce_platform_transaction` (
                `order_transaction_id` BINARY(16) NOT NULL,
                `order_transaction_version_id` BINARY(16) NOT NULL,
                `order_id` BINARY(16) NOT NULL,
                `sales_channel_id` BINARY(16) NOT NULL,
                `payment_method_id` BINARY(16) NOT NULL,
                `merchant_id` VARCHAR(100) NOT NULL,
                `merchant_reference` VARCHAR(100) NOT NULL,
                `environment` VARCHAR(16) NOT NULL,
                `technical_name` VARCHAR(100) NOT NULL,
                `commerce_case_id` VARCHAR(100) NULL,
                `checkout_id` VARCHAR(100) NULL,
                `payment_execution_id` VARCHAR(100) NULL,
                `payment_id` VARCHAR(100) NULL,
                `amount` BIGINT NOT NULL,
                `currency` CHAR(3) NOT NULL,
                `state` VARCHAR(24) NOT NULL DEFAULT 'new',
                `active_order_id` BINARY(16) GENERATED ALWAYS AS (CASE WHEN `technical_name` <> 'pcp_invoice' AND `state` NOT IN ('new', 'rejected', 'failed', 'cancelled') THEN `order_id` ELSE NULL END) STORED,
                `payment_flow` VARCHAR(16) NOT NULL DEFAULT 'order',
                `snapshot` JSON NULL,
                `redirect_url` TEXT NULL,
                `last_webhook_at` DATETIME(3) NULL,
                `next_sync_at` DATETIME(3) NULL,
                `sync_attempts` INT NOT NULL DEFAULT 0,
                `lock_owner` CHAR(32) NULL,
                `locked_until` DATETIME(3) NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NOT NULL,
                PRIMARY KEY (`order_transaction_id`),
                UNIQUE KEY `uniq.pcp.reference` (`merchant_reference`),
                UNIQUE KEY `uniq.pcp.order.payment` (`active_order_id`),
                UNIQUE KEY `uniq.pcp.checkout` (`merchant_id`, `environment`, `checkout_id`),
                KEY `idx.pcp.case` (`merchant_id`, `environment`, `commerce_case_id`),
                KEY `idx.pcp.payment` (`merchant_id`, `environment`, `payment_id`),
                KEY `idx.pcp.execution` (`merchant_id`, `environment`, `payment_execution_id`),
                KEY `idx.pcp.order` (`order_id`),
                KEY `idx.pcp.sync` (`next_sync_at`, `state`),
                CONSTRAINT `fk.pcp.transaction` FOREIGN KEY (`order_transaction_id`, `order_transaction_version_id`)
                    REFERENCES `order_transaction` (`id`, `version_id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL
        );
        $connection->executeStatement(
            <<<'SQL'
            CREATE TABLE IF NOT EXISTS `payone_commerce_platform_webhook` (
                `event_id` VARCHAR(100) NOT NULL,
                `merchant_id` VARCHAR(100) NOT NULL,
                `environment` VARCHAR(16) NOT NULL,
                `type` VARCHAR(100) NOT NULL,
                `body_hash` CHAR(64) NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                PRIMARY KEY (`merchant_id`, `environment`, `event_id`),
                KEY `idx.pcp.webhook.created` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL
        );
        $connection->executeStatement(
            <<<'SQL'
            CREATE TABLE IF NOT EXISTS `payone_commerce_platform_operation` (
                `id` CHAR(32) NOT NULL,
                `order_transaction_id` BINARY(16) NOT NULL,
                `operation` VARCHAR(24) NOT NULL,
                `request_hash` CHAR(64) NOT NULL,
                `request` JSON NOT NULL,
                `before_snapshot` JSON NOT NULL,
                `state` VARCHAR(24) NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx.pcp.operation.transaction` (`order_transaction_id`),
                CONSTRAINT `fk.pcp.operation.transaction` FOREIGN KEY (`order_transaction_id`)
                    REFERENCES `payone_commerce_platform_transaction` (`order_transaction_id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL
        );
        $connection->executeStatement(
            <<<'SQL'
            CREATE TABLE IF NOT EXISTS `payone_commerce_platform_aftersales_queue` (
                `id` CHAR(32) NOT NULL,
                `order_transaction_id` BINARY(16) NOT NULL,
                `operation` VARCHAR(24) NOT NULL,
                `selection` JSON NOT NULL,
                `state` VARCHAR(24) NOT NULL DEFAULT 'pending',
                `attempts` INT NOT NULL DEFAULT 0,
                `next_attempt_at` DATETIME(3) NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx.pcp.queue.due` (`state`, `next_attempt_at`),
                CONSTRAINT `fk.pcp.queue.transaction` FOREIGN KEY (`order_transaction_id`)
                    REFERENCES `payone_commerce_platform_transaction` (`order_transaction_id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            SQL
        );

        if (false === $connection->fetchOne("SHOW COLUMNS FROM `payone_commerce_platform_log` LIKE 'type'")) {
            $connection->executeStatement(
                "ALTER TABLE `payone_commerce_platform_log` ADD `type` VARCHAR(32) NOT NULL DEFAULT 'general', ADD INDEX `idx.pcp.log.type` (`type`, `created_at`), ADD INDEX `idx.pcp.log.created` (`created_at`)",
            );
        }

        if (false === $connection->fetchOne("SHOW COLUMNS FROM `payone_commerce_platform_payment_profile` LIKE 'scope_id'")) {
            if (false !== $connection->fetchOne(
                'SELECT COUNT(*) FROM payone_commerce_platform_payment_profile GROUP BY payment_method_id, sales_channel_id HAVING COUNT(*) > 1 LIMIT 1',
            )) {
                throw new \RuntimeException(
                    'Duplicate PAYONE payment profiles must be resolved before installing the integration.',
                );
            }
            // Channel UUIDs are immutable. UPDATE CASCADE on the source column is incompatible
            // with indexed generated columns in MariaDB; DELETE CASCADE remains unchanged.
            $connection->executeStatement(
                "ALTER TABLE `payone_commerce_platform_payment_profile` DROP FOREIGN KEY `fk.payone_commerce_platform_payment_profile.sales_channel_id`, ADD CONSTRAINT `fk.pcp.profile.channel` FOREIGN KEY (`sales_channel_id`) REFERENCES `sales_channel` (`id`) ON DELETE CASCADE, ADD `scope_id` BINARY(16) GENERATED ALWAYS AS (COALESCE(sales_channel_id, UNHEX('00000000000000000000000000000000'))) STORED, ADD UNIQUE KEY `uniq.pcp.profile.scope` (`payment_method_id`, `scope_id`)",
            );
        }
    }

    #[\Override]
    public function updateDestructive(Connection $connection): void
    {
    }
}
