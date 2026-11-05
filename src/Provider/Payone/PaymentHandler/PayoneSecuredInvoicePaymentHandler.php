<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Provider\Payone\PaymentHandler;

use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\FinancingPaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Core\Payone\Enum\AuthorizationMode;
use PayoneCommercePlatform\Shopware6\Integration\Payment\AbstractPcpPaymentHandler;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentHandlerServices;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentMethodContext;
use PayoneCommercePlatform\Shopware6\Provider\Payone\BnplInputValidator;
use PayoneCommercePlatform\Shopware6\Provider\Payone\Struct\BnplExtraConfig;
use PayoneCommercePlatform\Shopware6\Struct\PaymentProfileConfigStruct;

final class PayoneSecuredInvoicePaymentHandler extends AbstractPcpPaymentHandler
{
    public const PAYMENT_PRODUCT_ID = 3390;

    public function __construct(
        PaymentHandlerServices $services,
        private readonly BnplInputValidator $bnplValidator,
    ) {
        parent::__construct($services);
    }

    #[\Override]
    public function validateInput(array $input, PaymentProfileConfigStruct $profile): void
    {
        $this->bnplValidator->validate($input, $profile->requireExtraConfig(BnplExtraConfig::class));
    }

    #[\Override]
    public function buildPaymentMethod(PaymentMethodContext $context): PaymentMethodDto
    {
        $this->validateInput($context->input, $context->profile);

        return new FinancingPaymentMethodDto(
            self::PAYMENT_PRODUCT_ID,
            AuthorizationMode::PreAuthorization === $context->authorizationMode(),
            customerDevice: $context->customerDevice(),
        );
    }

    #[\Override]
    public function storefrontOptions(PaymentProfileConfigStruct $profile): array
    {
        return $this->bnplValidator->storefrontOptions($profile->requireExtraConfig(BnplExtraConfig::class));
    }

    #[\Override]
    public function storefrontFormTemplates(): array
    {
        return [
            '@PayoneCommercePlatform/storefront/component/payment/provider/payone/bnpl.html.twig',
        ];
    }

    #[\Override]
    protected function inputFields(): array
    {
        return BnplInputValidator::INPUT_FIELDS;
    }
}
