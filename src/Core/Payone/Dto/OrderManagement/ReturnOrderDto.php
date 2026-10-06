<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\OrderManagement;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\CommerceContextDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\QuantityItemDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\OperationType;

final readonly class ReturnOrderDto
{
    /** @param list<QuantityItemDto> $items */
    public function __construct(
        public CommerceContextDto $context,
        public OperationType $type,
        public array $items = [],
        public string|null $reason = null,
    ) {
    }
}
