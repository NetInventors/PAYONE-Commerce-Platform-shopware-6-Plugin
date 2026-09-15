<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentExecution;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\FundSplitDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\MoneyDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\PaymentStatusDetailsDto;

final readonly class PaymentOperationResultDto
{
    public function __construct(
        public string|null $paymentId,
        public MoneyDto|null $amount,
        public string|null $status,
        public PaymentStatusDetailsDto|null $statusDetails,
        public string|null $merchantReference = null,
        public string|null $paymentMethod = null,
        public FundSplitDto|null $fundSplit = null,
    ) {
    }
}
