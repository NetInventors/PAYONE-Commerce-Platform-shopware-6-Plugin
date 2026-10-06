<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\BankAccountDto;

final readonly class InstallmentCompletionDto implements CompletePaymentMethodDto
{
    public function __construct(
        public string $installmentOptionId,
        public BankAccountDto $bankAccount,
    ) {
    }
}
