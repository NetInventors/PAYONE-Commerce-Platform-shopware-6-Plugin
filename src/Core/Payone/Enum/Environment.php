<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Enum;

enum Environment: string
{
    case Live = 'live';
    case Test = 'test';
}
