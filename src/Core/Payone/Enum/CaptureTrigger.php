<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Enum;

enum CaptureTrigger: string
{
    case Shipping           = 'shipping';
    case Delivery           = 'delivery';
    case Availability       = 'availability';
    case ServiceFulfillment = 'serviceFulfillment';
    case Other              = 'other';
}
