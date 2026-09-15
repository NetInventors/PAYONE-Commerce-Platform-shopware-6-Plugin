<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentInformation;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\MoneyDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\PaymentChannel;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\PaymentType;

final readonly class CreatePaymentInformationRequest
{
    public function __construct(
        public string $merchantId,
        public string $commerceCaseId,
        public string $checkoutId,
        public MoneyDto $amount,
        public PaymentType $type,
        public PaymentChannel $paymentChannel,
        public int $paymentProductId,
        public string|null $merchantReference = null,
    ) {
    }
}
