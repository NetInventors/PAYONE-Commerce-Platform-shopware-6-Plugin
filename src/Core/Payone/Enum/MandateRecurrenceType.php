<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Enum;

enum MandateRecurrenceType: string
{
    case Unique    = 'UNIQUE';
    case Recurring = 'RECURRING';
}
