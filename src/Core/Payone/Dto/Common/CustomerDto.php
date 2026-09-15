<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common;

final readonly class CustomerDto
{
    public function __construct(
        public string|null $merchantCustomerId = null,
        public AddressDto|null $billingAddress = null,
        public string|null $email = null,
        public string|null $phoneNumber = null,
        public string|null $firstName = null,
        public string|null $surname = null,
        public string|null $title = null,
        public string|null $companyName = null,
        public string|null $locale = null,
        public string|null $fiscalNumber = null,
        public string|null $dateOfBirth = null,
    ) {
    }
}
