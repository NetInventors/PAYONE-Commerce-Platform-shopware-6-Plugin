<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Integration\Payment\Method;

use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\BankAccountDto;
use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\FinancingPaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Core\Payone\Enum\AuthorizationMode;
use PayoneCommercePlatform\Shopware6\Integration\Payment\BnplInputValidator;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentInputException;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentInputValidator;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentMethodContext;

final readonly class SecuredDirectDebitPaymentMethodHandler extends AbstractPaymentMethodHandler
{
    public function __construct(
        private PaymentInputValidator $inputValidator,
        private BnplInputValidator $bnplValidator,
    ) {
        parent::__construct(['pcp_secured_direct_debit']);
    }

    #[\Override]
    public function validate(array $input, array $extra): void
    {
        if (!$this->inputValidator->validIban($input['iban'] ?? '')) {
            throw new PaymentInputException('Invalid IBAN.');
        }

        $this->inputValidator->required($input, 'accountHolder', 50);

        if ('1' !== ($input['mandateAccepted'] ?? '')) {
            throw new PaymentInputException('Mandate consent is required.');
        }

        $this->bnplValidator->validate($input, $extra);
    }

    #[\Override]
    public function build(PaymentMethodContext $context): PaymentMethodDto
    {
        $this->validate($context->input, $context->extra);

        return new FinancingPaymentMethodDto(
            3392,
            AuthorizationMode::PreAuthorization === $context->authorizationMode(),
            new BankAccountDto(
                $this->inputValidator->normalizeIban($context->input['iban']),
                $context->input['accountHolder'],
            ),
            $context->customerDevice(),
        );
    }
}
