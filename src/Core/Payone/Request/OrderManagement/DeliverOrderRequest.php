<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Request\OrderManagement;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\QuantityItemDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\CancellationReason;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\OperationType;

final readonly class DeliverOrderRequest
{
    /** @param list<QuantityItemDto> $items */
    public function __construct(
        public string $merchantId,
        public string $commerceCaseId,
        public string $checkoutId,
        public OperationType $type,
        public bool $final,
        public array $items = [],
        public CancellationReason|null $cancellationReason = null,
    ) {
    }
}
