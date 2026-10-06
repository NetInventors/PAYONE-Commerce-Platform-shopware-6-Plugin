<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Request\CommerceCase;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\CheckoutInputDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\CustomerDto;

final readonly class CreateCommerceCaseRequest
{
    public function __construct(
        public string $merchantId,
        public string|null $merchantReference = null,
        public CustomerDto|null $customer = null,
        public CheckoutInputDto|null $checkout = null,
        public \DateTimeImmutable|null $createdAt = null,
    ) {
    }
}
