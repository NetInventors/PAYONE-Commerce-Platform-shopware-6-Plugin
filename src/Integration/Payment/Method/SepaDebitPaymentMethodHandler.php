<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment\Method;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\BankAccountDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\SepaDirectDebitPaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentInputException;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentInputValidator;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentMethodContext;
use NetInventors\PayoneCommercePlatform\Integration\Serialization\ArrayData;

final readonly class SepaDebitPaymentMethodHandler extends AbstractPaymentMethodHandler
{
    public function __construct(
        private PaymentInputValidator $inputValidator,
    ) {
        parent::__construct(['pcp_debit']);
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

        if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{3}[A-Z0-9]{1,28}$/', (string) ($extra['creditorId'] ?? ''))) {
            throw new \InvalidArgumentException('SEPA creditor ID is missing or invalid.');
        }
    }

    #[\Override]
    public function build(PaymentMethodContext $context): PaymentMethodDto
    {
        $this->validate($context->input, $context->extra);

        return new SepaDirectDebitPaymentMethodDto(
            771,
            bankAccount: new BankAccountDto(
                $this->inputValidator->normalizeIban($context->input['iban']),
                $context->input['accountHolder'],
            ),
            uniqueMandateReference: $context->reference,
            dateOfSignature: gmdate('Ymd'),
            creditorId: ArrayData::string($context->extra, 'creditorId'),
            customerDevice: $context->customerDevice(),
        );
    }
}
