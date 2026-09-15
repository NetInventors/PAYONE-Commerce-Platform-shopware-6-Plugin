<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common;

final readonly class PaymentStatusDetailsDto
{
    public function __construct(
        public string|null $statusCategory,
        public bool|null $cancellable,
        public bool|null $authorized,
        public bool|null $refundable,
    ) {
    }
}
