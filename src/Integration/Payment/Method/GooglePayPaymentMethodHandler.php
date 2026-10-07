<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment\Method;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\MobilePaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentInputValidator;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentMethodContext;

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
