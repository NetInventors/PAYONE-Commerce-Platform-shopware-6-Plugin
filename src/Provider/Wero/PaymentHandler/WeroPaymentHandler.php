<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Provider\Wero\PaymentHandler;

use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\WeroPaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Integration\Payment\AbstractPcpPaymentHandler;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentMethodContext;

final class WeroPaymentHandler extends AbstractPcpPaymentHandler
{
    public const PAYMENT_PRODUCT_ID = 900;

    /**
     * PAYONE only supports Wero as a direct sale, so the profile's authorization method does not apply.
     */
    #[\Override]
    public function buildPaymentMethod(PaymentMethodContext $context): PaymentMethodDto
    {
        return new WeroPaymentMethodDto(
            self::PAYMENT_PRODUCT_ID,
            $context->returnUrl,
            $context->customerDevice(),
        );
    }
}
