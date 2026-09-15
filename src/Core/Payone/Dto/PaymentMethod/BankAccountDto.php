<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod;

final readonly class BankAccountDto
{
    public function __construct(
        public string $iban,
        public string $accountHolder,
        public string|null $bic = null,
    ) {
    }
}
