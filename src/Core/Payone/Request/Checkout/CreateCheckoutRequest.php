<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\CheckoutInputDto;

final readonly class CreateCheckoutRequest
{
    public function __construct(
        public string $merchantId,
        public string $commerceCaseId,
        public CheckoutInputDto $checkout,
    ) {
    }
}
