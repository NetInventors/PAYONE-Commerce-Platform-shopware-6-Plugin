<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\CustomerDeviceDto;

final readonly class FinancingPaymentMethodDto implements PaymentMethodDto
{
    public function __construct(
        private int $paymentProductId,
        public bool $requiresApproval = true,
        public BankAccountDto|null $bankAccount = null,
        public CustomerDeviceDto|null $customerDevice = null,
    ) {
    }

    #[\Override]
    public function paymentProductId(): int
    {
        return $this->paymentProductId;
    }
}
