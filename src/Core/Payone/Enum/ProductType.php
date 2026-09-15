<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Enum;

enum ProductType: string
{
    case Goods       = 'GOODS';
    case Shipment    = 'SHIPMENT';
    case HandlingFee = 'HANDLING_FEE';
    case Discount    = 'DISCOUNT';
}
