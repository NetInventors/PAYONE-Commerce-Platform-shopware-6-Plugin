<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentExecution;

final readonly class PausePaymentResultDto
{
    public function __construct(
        public string|null $status,
    ) {
    }
}
