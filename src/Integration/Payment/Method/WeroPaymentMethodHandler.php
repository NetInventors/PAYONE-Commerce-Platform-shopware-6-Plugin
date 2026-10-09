<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment\Method;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\WeroPaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentMethodContext;

final readonly class WeroPaymentMethodHandler extends AbstractPaymentMethodHandler
{
    public function __construct()
    {
        parent::__construct(['pcp_wero']);
    }

    #[\Override]
    public function validate(array $input, array $extra): void
    {
    }

    #[\Override]
    public function build(PaymentMethodContext $context): PaymentMethodDto
    {
        return new WeroPaymentMethodDto(
            900,
            $context->returnUrl,
            $context->customerDevice(),
        );
    }
}
