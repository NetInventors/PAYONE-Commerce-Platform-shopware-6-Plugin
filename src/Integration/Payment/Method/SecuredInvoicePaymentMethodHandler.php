<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Integration\Payment\Method;

use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\FinancingPaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Core\Payone\Enum\AuthorizationMode;
use PayoneCommercePlatform\Shopware6\Integration\Payment\BnplInputValidator;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentMethodContext;

final readonly class SecuredInvoicePaymentMethodHandler extends AbstractPaymentMethodHandler
{
    public function __construct(
        private BnplInputValidator $bnplValidator,
    ) {
        parent::__construct(['pcp_secured_invoice']);
    }

    #[\Override]
    public function validate(array $input, array $extra): void
    {
        $this->bnplValidator->validate($input, $extra);
    }

    #[\Override]
    public function build(PaymentMethodContext $context): PaymentMethodDto
    {
        $this->validate($context->input, $context->extra);

        return new FinancingPaymentMethodDto(
            3390,
            AuthorizationMode::PreAuthorization === $context->authorizationMode(),
            customerDevice: $context->customerDevice(),
        );
    }
}
