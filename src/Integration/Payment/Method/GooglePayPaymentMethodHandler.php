<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Integration\Payment\Method;

use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\MobilePaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentInputValidator;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentMethodContext;

final readonly class GooglePayPaymentMethodHandler extends AbstractPaymentMethodHandler
{
    public function __construct(
        private PaymentInputValidator $inputValidator,
    ) {
        parent::__construct(['pcp_google_pay']);
    }

    #[\Override]
    public function validate(array $input, array $extra): void
    {
        $this->inputValidator->required($input, 'walletToken', 32768);
    }

    #[\Override]
    public function build(PaymentMethodContext $context): PaymentMethodDto
    {
        $this->validate($context->input, $context->extra);

        return new MobilePaymentMethodDto(
            320,
            $context->authorizationMode(),
            base64_encode($context->input['walletToken']),
            customerDevice: $context->customerDevice(),
            returnUrl: $context->returnUrl,
        );
    }
}
