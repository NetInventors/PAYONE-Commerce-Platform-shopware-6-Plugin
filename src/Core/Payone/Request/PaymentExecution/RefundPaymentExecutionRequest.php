<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\FundSplitDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\LineItemDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\MoneyDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\RefundPaymentReferenceDto;

final readonly class RefundPaymentExecutionRequest
{
    /** @param list<LineItemDto> $returnItems */
    public function __construct(
        public string $merchantId,
        public string $commerceCaseId,
        public string $checkoutId,
        public string $paymentExecutionId,
        public MoneyDto|null $amount = null,
        public RefundPaymentReferenceDto|null $reference = null,
        public string|null $returnReason = null,
        public array $returnItems = [],
        public FundSplitDto|null $fundSplit = null,
    ) {
    }
}
