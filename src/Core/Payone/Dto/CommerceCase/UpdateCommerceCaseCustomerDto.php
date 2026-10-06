<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\CommerceCase;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\CustomerDto;

final readonly class UpdateCommerceCaseCustomerDto
{
    public function __construct(
        public CommerceCaseReferenceDto $reference,
        public CustomerDto $customer,
    ) {
    }
}
