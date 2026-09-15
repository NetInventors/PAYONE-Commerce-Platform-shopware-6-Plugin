<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentIntent;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\LineItemDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\MoneyDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\PaymentReferenceDto;

final readonly class CreatePaymentIntentRequest
{
    /** @param list<LineItemDto> $lineItems */
    public function __construct(
        public string $merchantId,
        public MoneyDto|null $amount = null,
        public PaymentReferenceDto|null $reference = null,
        public array $lineItems = [],
        public bool|null $requiresApproval = null,
        public int|null $paymentProductId = null,
        public bool|null $addressSelectionAtPayPal = null,
        public bool|null $javaScriptSdkFlow = null,
        public string|null $returnUrl = null,
    ) {
    }
}
