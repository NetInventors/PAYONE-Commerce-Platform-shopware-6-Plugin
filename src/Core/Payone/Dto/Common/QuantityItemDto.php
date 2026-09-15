<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common;

final readonly class QuantityItemDto
{
    public function __construct(
        public string $payoneItemId,
        public int $quantity,
    ) {
    }
}
