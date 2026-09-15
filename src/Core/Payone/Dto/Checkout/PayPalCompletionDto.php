<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout;

final readonly class PayPalCompletionDto implements CompletePaymentMethodDto
{
    public function __construct(
        public bool $javaScriptSdkFlow = true,
    ) {
    }
}
