<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Enum;

enum AuthorizationMode: string
{
    case PreAuthorization = 'PRE_AUTHORIZATION';
    case Sale             = 'SALE';
}
