<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentExecution;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\FundSplitDto;

final readonly class FundSplitResultDto
{
    public function __construct(
        public string|null $fundSplitId,
        public string|null $paymentExecutionId,
        public string|null $eventId,
        public FundSplitDto|null $fundSplit,
    ) {
    }
}
