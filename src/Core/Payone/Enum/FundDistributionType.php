<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Enum;

enum FundDistributionType: string
{
    case SellerRevenue = 'SELLER_REVENUE';
    case CommissionFee = 'COMMISSION_FEE';
    case ShippingCosts = 'SHIPPING_COSTS';
    case Tax           = 'TAX';
    case PlatformFee   = 'PLATFORM_FEE';
    case Other         = 'OTHER';
}
