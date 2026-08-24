<?php

declare(strict_types=1);

use NetInventors\PayoneCommercePlatform\Provider;

return [
    Provider\ApplePay\PaymentMethod\StandardPaymentMethod::class,
    Provider\Card\PaymentMethod\StandardPaymentMethod::class,
    Provider\GooglePay\PaymentMethod\StandardPaymentMethod::class,
    Provider\PayPal\PaymentMethod\StandardV2PaymentMethod::class,
    Provider\Payone\PaymentMethod\DebitPaymentMethod::class,
    Provider\Payone\PaymentMethod\SecuredDirectDebitPaymentMethod::class,
    Provider\Payone\PaymentMethod\SecuredInvoicePaymentMethod::class,
    Provider\Payone\PaymentMethod\SecuredInstallmentPaymentMethod::class,
    Provider\Payone\PaymentMethod\SepaCreditTransferPaymentMethod::class,
    Provider\Wero\PaymentMethod\StandardPaymentMethod::class,
];
