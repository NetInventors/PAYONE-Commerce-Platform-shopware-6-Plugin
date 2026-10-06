<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\OrderManagement;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\LineItemResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\PaymentResultDto;

final readonly class OrderResultDto
{
    /** @param list<LineItemResultDto> $lineItems */
    public function __construct(
        public PaymentResultDto|null $payment,
        public array $lineItems,
    ) {
    }
}
