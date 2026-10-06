<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout;

final readonly class CreateCheckoutDto
{
    public function __construct(
        public string $merchantId,
        public string $commerceCaseId,
        public CheckoutInputDto $checkout,
    ) {
    }
}
