<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Enum;

enum RefreshType: string
{
    case PaymentEvents          = 'PAYMENT_EVENTS';
    case PaymentProviderDetails = 'PAYMENT_PROVIDER_DETAILS';
}
