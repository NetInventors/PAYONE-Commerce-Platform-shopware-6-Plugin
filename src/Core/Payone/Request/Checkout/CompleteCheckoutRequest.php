<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\CompletePaymentMethodDto;

final readonly class CompleteCheckoutRequest
{
    public function __construct(
        public string $merchantId,
        public string $commerceCaseId,
        public string $checkoutId,
        public CompletePaymentMethodDto $paymentMethod,
    ) {
    }
}
