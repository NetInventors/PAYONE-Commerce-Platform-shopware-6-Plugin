<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Migration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Shopware\Core\Framework\Migration\MigrationStep;

/**
 * @internal
 */
final class Migration1785159649InitialRelease extends MigrationStep
{
    #[\Override]
    public function getCreationTimestamp(): int
    {
        return 1785159649;
    }

    /**
     * @throws Exception
     */
    #[\Override]
    public function update(Connection $connection): void
    {
        $this->createLogTable($connection);
    }

    #[\Override]
    public function updateDestructive(Connection $connection): void
    {
        // implement update destructive
    }

    private function createLogTable(Connection $connection): void
    {
        $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS `payone_commerce_platform_log` (
                `id` BINARY(16) NOT NULL,
                `message` VARCHAR(255) NOT NULL,
                `level` INT(11) NOT NULL,
                `channel` VARCHAR(255) NOT NULL,
                `context` JSON NULL,
                `extra` JSON NULL,
                `payment_method_id` BINARY(16) NULL,
                `order_id` BINARY(16) NULL,
                `order_version_id` BINARY(16) NULL,
                `process_id` VARCHAR(32) NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                CONSTRAINT `json.payone_commerce_platform_log.context` CHECK (JSON_VALID(`context`)),
                CONSTRAINT `json.payone_commerce_platform_log.extra` CHECK (JSON_VALID(`extra`)),
                KEY `fk.payone_commerce_platform_log.payment_method_id` (`payment_method_id`),
                KEY `fk.payone_commerce_platform_log.order_id` (`order_id`, `order_version_id`),
                CONSTRAINT `fk.payone_commerce_platform_log.payment_method_id` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_method` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
                CONSTRAINT `fk.payone_commerce_platform_log.order_id` FOREIGN KEY (`order_id`, `order_version_id`) REFERENCES `order` (`id`, `version_id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        SQL;

        $connection->executeStatement($sql);
    }
}
