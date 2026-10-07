<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Unit;

use NetInventors\PayoneCommercePlatform\Integration\Payment\BnplInputValidator;
use NetInventors\PayoneCommercePlatform\Integration\Payment\Method\ApplePayPaymentMethodHandler;
use NetInventors\PayoneCommercePlatform\Integration\Payment\Method\CardPaymentMethodHandler;
use NetInventors\PayoneCommercePlatform\Integration\Payment\Method\GooglePayPaymentMethodHandler;
use NetInventors\PayoneCommercePlatform\Integration\Payment\Method\InvoicePaymentMethodHandler;
use NetInventors\PayoneCommercePlatform\Integration\Payment\Method\PayPalPaymentMethodHandler;
use NetInventors\PayoneCommercePlatform\Integration\Payment\Method\SecuredDirectDebitPaymentMethodHandler;
use NetInventors\PayoneCommercePlatform\Integration\Payment\Method\SecuredInvoicePaymentMethodHandler;
use NetInventors\PayoneCommercePlatform\Integration\Payment\Method\SepaDebitPaymentMethodHandler;
use NetInventors\PayoneCommercePlatform\Integration\Payment\Method\WeroPaymentMethodHandler;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentInputValidator;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentMethodBuilder;
use Symfony\Component\Validator\Validation;

final class PaymentMethodBuilderFactory
{
    public static function create(): PaymentMethodBuilder
    {
        $input = new PaymentInputValidator(Validation::createValidator());
        $bnpl  = new BnplInputValidator($input);
        $json  = JsonSerializerFactory::create();

        return new PaymentMethodBuilder(
            [
                new CardPaymentMethodHandler($input),
                new PayPalPaymentMethodHandler(),
                new WeroPaymentMethodHandler(),
                new GooglePayPaymentMethodHandler($input),
                new ApplePayPaymentMethodHandler($input, $json),
                new SepaDebitPaymentMethodHandler($input),
                new SecuredDirectDebitPaymentMethodHandler($input, $bnpl),
                new SecuredInvoicePaymentMethodHandler($bnpl),
                new InvoicePaymentMethodHandler(),
            ],
            $input,
        );
    }
}
