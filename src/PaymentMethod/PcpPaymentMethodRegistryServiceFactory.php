<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\PaymentMethod;

final class PcpPaymentMethodRegistryServiceFactory
{
    public static function create(): PcpPaymentMethodRegistry
    {
        return PcpPaymentMethodRegistryFactory::create(\dirname(__DIR__));
    }
}
