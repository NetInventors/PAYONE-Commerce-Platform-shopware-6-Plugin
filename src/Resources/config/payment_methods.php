<?php

declare(strict_types=1);

use NetInventors\PayoneCommercePlatform\Provider;

return [
    Provider\Alipay\PaymentMethod\StandardPaymentMethod::class,
    Provider\ApplePay\PaymentMethod\StandardPaymentMethod::class,
    Provider\Card\PaymentMethod\StandardPaymentMethod::class,
    Provider\Card\PaymentMethod\ClickToPayPaymentMethod::class,
    Provider\GooglePay\PaymentMethod\StandardPaymentMethod::class,
    Provider\IDeal\PaymentMethod\StandardPaymentMethod::class,
    Provider\PayPal\PaymentMethod\StandardV2PaymentMethod::class,
    Provider\Payone\PaymentMethod\DebitPaymentMethod::class,
    Provider\Payone\PaymentMethod\SecuredDirectDebitPaymentMethod::class,
    Provider\Payone\PaymentMethod\SecuredInvoicePaymentMethod::class,
    Provider\Payone\PaymentMethod\SecuredInstallmentPaymentMethod::class,
    Provider\Payone\PaymentMethod\SepaCreditTransferPaymentMethod::class,
    Provider\Przelewy24\PaymentMethod\StandardPaymentMethod::class,
    Provider\SofortBanking\PaymentMethod\StandardPaymentMethod::class,
    Provider\WeChatPay\PaymentMethod\StandardPaymentMethod::class,
    Provider\Wero\PaymentMethod\StandardPaymentMethod::class,
];
