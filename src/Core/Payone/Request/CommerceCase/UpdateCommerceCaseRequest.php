<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Request\CommerceCase;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\CustomerDto;

final readonly class UpdateCommerceCaseRequest
{
    public function __construct(
        public string $merchantId,
        public string $commerceCaseId,
        public CustomerDto $customer,
    ) {
    }
}
