<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Tests\Unit;

use PayoneCommercePlatform\Shopware6\Integration\Payment\BnplInputValidator;
use PayoneCommercePlatform\Shopware6\Integration\Payment\Method\ApplePayPaymentMethodHandler;
use PayoneCommercePlatform\Shopware6\Integration\Payment\Method\CardPaymentMethodHandler;
use PayoneCommercePlatform\Shopware6\Integration\Payment\Method\GooglePayPaymentMethodHandler;
use PayoneCommercePlatform\Shopware6\Integration\Payment\Method\PayPalPaymentMethodHandler;
use PayoneCommercePlatform\Shopware6\Integration\Payment\Method\SecuredDirectDebitPaymentMethodHandler;
use PayoneCommercePlatform\Shopware6\Integration\Payment\Method\SecuredInvoicePaymentMethodHandler;
use PayoneCommercePlatform\Shopware6\Integration\Payment\Method\SepaDebitPaymentMethodHandler;
use PayoneCommercePlatform\Shopware6\Integration\Payment\Method\WeroPaymentMethodHandler;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentInputValidator;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentMethodBuilder;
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
            ],
            $input,
        );
    }
}
