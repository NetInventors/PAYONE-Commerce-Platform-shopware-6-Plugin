<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution;

use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\RefreshType;

final readonly class RefreshPaymentRequest
{
    public function __construct(
        public string $merchantId,
        public string $commerceCaseId,
        public string $checkoutId,
        public string $paymentExecutionId,
        public RefreshType $type,
    ) {
    }
}
