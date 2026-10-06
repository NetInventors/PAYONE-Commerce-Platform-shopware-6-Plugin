<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentInformation;

final readonly class CardPaymentDetailsDto
{
    public function __construct(
        public string|null $maskedCardNumber,
        public string|null $paymentProcessingToken,
        public string|null $reportingToken,
        public string|null $cardAuthorizationId,
    ) {
    }
}
