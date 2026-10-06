<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common;

use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\FundDistributionType;

final readonly class FundDistributionDto
{
    public function __construct(
        public string $accountId,
        public int $amount,
        public FundDistributionType $type,
        public string|null $id = null,
        public string|null $description = null,
        public string|null $merchantReference = null,
        public string|null $merchantParameters = null,
    ) {
    }
}
