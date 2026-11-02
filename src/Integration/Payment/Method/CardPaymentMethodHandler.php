<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Integration\Payment\Method;

use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\CardPaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentInputException;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentInputValidator;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentMethodContext;
use PayoneCommercePlatform\Shopware6\Integration\Serialization\ArrayData;

final readonly class CardPaymentMethodHandler extends AbstractPaymentMethodHandler
{
    public const PRODUCTS = [
        'visa'       => 1,
        'amex'       => 2,
        'mastercard' => 3,
        'maestro'    => 117,
        'jcb'        => 125,
        'diners'     => 132,
    ];

    public function __construct(
        private PaymentInputValidator $inputValidator,
    ) {
        parent::__construct(['pcp_card']);
    }

    #[\Override]
    public function validate(array $input, array $extra): void
    {
        $this->inputValidator->required($input, 'paymentProcessingToken', 8192);
        $scheme  = strtolower($input['cardScheme'] ?? '');
        $allowed = isset($extra['allowedCardSchemes'])
            ? ArrayData::strings($extra, 'allowedCardSchemes')
            : array_keys(self::PRODUCTS);

        if (!isset(self::PRODUCTS[$scheme]) || !in_array($scheme, $allowed, true)) {
            throw new PaymentInputException('Unsupported card scheme.');
        }
    }

    #[\Override]
    public function build(PaymentMethodContext $context): PaymentMethodDto
    {
        $this->validate($context->input, $context->extra);
        $scheme = strtolower($context->input['cardScheme']);

        return new CardPaymentMethodDto(
            self::PRODUCTS[$scheme],
            $context->authorizationMode(),
            paymentProcessingToken: $context->input['paymentProcessingToken'],
            returnUrl: $context->returnUrl,
            customerDevice: $context->customerDevice(),
        );
    }
}
