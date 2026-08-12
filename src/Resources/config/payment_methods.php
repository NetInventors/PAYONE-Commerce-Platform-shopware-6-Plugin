<?php

declare(strict_types=1);

use NetInventors\PayoneCommercePlatform\Provider;

return [
    Provider\ApplePay\PaymentMethod\StandardPaymentMethod::class,
    Provider\GooglePay\PaymentMethod\StandardPaymentMethod::class,
    Provider\PayPal\PaymentMethod\StandardV2PaymentMethod::class,
];
