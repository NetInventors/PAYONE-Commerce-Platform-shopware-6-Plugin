<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common;

final readonly class RefundPaymentReferenceDto
{
    public function __construct(
        public string $merchantReference,
        public string|null $captureReference = null,
    ) {
    }
}
