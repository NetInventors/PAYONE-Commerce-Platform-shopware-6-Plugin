<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\OrderManagement;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\LineItemResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\MoneyDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\PaymentStatusDetailsDto;

final readonly class RefundResultDto
{
    /** @param list<LineItemResultDto> $lineItems */
    public function __construct(
        public string|null $refundId,
        public MoneyDto|null $refundedAmount,
        public string|null $paymentStatus,
        public PaymentStatusDetailsDto|null $statusDetails,
        public array $lineItems,
    ) {
    }
}
