<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentInformation;

final readonly class GetPaymentInformationRequest
{
    public function __construct(
        public string $merchantId,
        public string $commerceCaseId,
        public string $checkoutId,
        public string $paymentInformationId,
    ) {
    }
}
