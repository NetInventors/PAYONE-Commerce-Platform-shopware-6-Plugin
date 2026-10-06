<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Enum;

enum PaymentChannel: string
{
    case Ecommerce = 'ECOMMERCE';
    case Pos       = 'POS';
}
