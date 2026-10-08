<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment\Method;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\PayPalPaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentMethodContext;

final readonly class PayPalPaymentMethodHandler extends AbstractPaymentMethodHandler
{
    public function __construct()
    {
        parent::__construct(['pcp_paypal_v2']);
    }

    #[\Override]
    public function validate(array $input, array $extra): void
    {
    }

    #[\Override]
    public function build(PaymentMethodContext $context): PaymentMethodDto
    {
        return new PayPalPaymentMethodDto(
            840,
            $context->authorizationMode(),
            $context->returnUrl,
            customerDevice: $context->customerDevice(),
        );
    }
}
