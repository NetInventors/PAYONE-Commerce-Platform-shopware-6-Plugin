<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Integration\Payment\Method;

use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\PayPalPaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentMethodContext;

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
