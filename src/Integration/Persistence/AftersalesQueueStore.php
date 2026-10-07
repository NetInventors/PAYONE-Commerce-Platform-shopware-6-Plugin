<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Persistence;

use Doctrine\DBAL\Connection;
use NetInventors\PayoneCommercePlatform\Integration\Serialization\JsonSerializer;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * @psalm-type QueueRecord = array{
 *     id: string,
 *     order_transaction_id: string,
 *     operation: string,
 *     selection: array<array-key, mixed>,
 *     state: string,
 *     attempts: int,
 *     next_attempt_at: string,
 *     created_at: string
 * }
 */
final readonly class AftersalesQueueStore
{
    public function __construct(
        private Connection $connection,
        private JsonSerializer $json,
    ) {
    }

    /**
     * The queue id is deterministic; INSERT IGNORE is intentional idempotency protection.
     *
     * @param array<array-key, mixed> $selection
     */
    public function enqueue(string $id, string $transactionId, string $operation, array $selection): void
    {
        $now = TransactionStore::now();
        $this->connection->executeStatement(
            'INSERT IGNORE INTO payone_commerce_platform_aftersales_queue (id, order_transaction_id, operation, selection, next_attempt_at, created_at) VALUES (:id, :transaction, :operation, :selection, :now, :now)',
            [
                'id'          => $id,
                'transaction' => Uuid::fromHexToBytes($transactionId),
                'operation'   => $operation,
                'selection'   => $this->json->encode($selection),
                'now'         => $now,
            ],
        );
    }

    /** @return list<QueueRecord> */
    public function due(int $limit = 5): array
    {
        return array_map(
            $this->decode(...),
            $this->connection->fetchAllAssociative(
                "SELECT * FROM payone_commerce_platform_aftersales_queue WHERE state = 'pending' AND next_attempt_at <= UTC_TIMESTAMP(3) ORDER BY next_attempt_at LIMIT " . max(1, $limit),
            ),
        );
    }

    /** @param array{state?: string, attempts?: int, next_attempt_at?: string} $values */
    public function update(string $id, array $values): void
    {
        if (array_diff(array_keys($values), ['state', 'attempts', 'next_attempt_at'])) {
            throw new \InvalidArgumentException('Invalid aftersales queue field.');
        }

        $this->connection->update('payone_commerce_platform_aftersales_queue', $values, ['id' => $id]);
    }

    /** @return list<array{id: string, operation: string, state: string, attempts: int, created_at: string}> */
    public function forTransaction(string $transactionId, int $limit = 20): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT id, operation, state, attempts, created_at FROM payone_commerce_platform_aftersales_queue WHERE order_transaction_id = :id ORDER BY created_at DESC LIMIT ' . max(1, $limit),
            ['id' => Uuid::fromHexToBytes($transactionId)],
        );

        return array_map(
            static fn (array $row): array => [
                'id'         => (string) $row['id'],
                'operation'  => (string) $row['operation'],
                'state'      => (string) $row['state'],
                'attempts'   => (int) $row['attempts'],
                'created_at' => (string) $row['created_at'],
            ],
            $rows,
        );
    }

    /**
     * @param array<string, mixed> $row
     * @return QueueRecord
     */
    private function decode(array $row): array
    {
        return [
            'id'                   => (string) $row['id'],
            'order_transaction_id' => Uuid::fromBytesToHex((string) $row['order_transaction_id']),
            'operation'            => (string) $row['operation'],
            'selection'            => $this->json->decodeArray((string) $row['selection'], 16),
            'state'                => (string) $row['state'],
            'attempts'             => (int) $row['attempts'],
            'next_attempt_at'      => (string) $row['next_attempt_at'],
            'created_at'           => (string) $row['created_at'],
        ];
    }
}
