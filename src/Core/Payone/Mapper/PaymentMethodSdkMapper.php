<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Mapper;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\CompletePaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\InstallmentCompletionDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\PayPalCompletionDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\BankAccountDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\CardPaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\FinancingPaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\MobilePaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\PayPalPaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\SepaDirectDebitPaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\WeroPaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\AuthorizationMode;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneMappingException;
use PayoneCommercePlatform\Sdk\Models\AuthorizationMode as SdkAuthorizationMode;
use PayoneCommercePlatform\Sdk\Models\BankAccountInformation;
use PayoneCommercePlatform\Sdk\Models\CaptureTrigger as SdkCaptureTrigger;
use PayoneCommercePlatform\Sdk\Models\CardPaymentMethodSpecificInput;
use PayoneCommercePlatform\Sdk\Models\CompletePaymentMethodSpecificInput;
use PayoneCommercePlatform\Sdk\Models\CompletePaymentProduct840Action;
use PayoneCommercePlatform\Sdk\Models\CompletePaymentProduct840SpecificInput;
use PayoneCommercePlatform\Sdk\Models\FinancingPaymentMethodSpecificInput;
use PayoneCommercePlatform\Sdk\Models\MandateRecurrenceType;
use PayoneCommercePlatform\Sdk\Models\MobilePaymentMethodSpecificInput;
use PayoneCommercePlatform\Sdk\Models\PaymentChannel;
use PayoneCommercePlatform\Sdk\Models\PaymentMethodSpecificInput;
use PayoneCommercePlatform\Sdk\Models\PaymentProduct3391SpecificInput;
use PayoneCommercePlatform\Sdk\Models\PaymentProduct3392SpecificInput;
use PayoneCommercePlatform\Sdk\Models\ProcessingMandateInformation;
use PayoneCommercePlatform\Sdk\Models\RedirectionData;
use PayoneCommercePlatform\Sdk\Models\RedirectPaymentMethodSpecificInput;
use PayoneCommercePlatform\Sdk\Models\RedirectPaymentProduct840SpecificInput;
use PayoneCommercePlatform\Sdk\Models\RedirectPaymentProduct900SpecificInput;
use PayoneCommercePlatform\Sdk\Models\SepaDirectDebitPaymentMethodSpecificInput;
use PayoneCommercePlatform\Sdk\Models\SepaDirectDebitPaymentProduct771SpecificInput;

final readonly class PaymentMethodSdkMapper
{
    public function __construct(
        private CommonSdkMapper $commonMapper,
    ) {
    }

    public function map(PaymentMethodDto $paymentMethod): PaymentMethodSpecificInput
    {
        return match (true) {
            $paymentMethod instanceof CardPaymentMethodDto            => new PaymentMethodSpecificInput(
                cardPaymentMethodSpecificInput: new CardPaymentMethodSpecificInput(
                    authorizationMode: $this->mapAuthorizationMode($paymentMethod->authorizationMode),
                    paymentProcessingToken: $paymentMethod->paymentProcessingToken,
                    reportingToken: $paymentMethod->reportingToken,
                    paymentProductId: $paymentMethod->paymentProductId(),
                    returnUrl: $paymentMethod->returnUrl,
                ),
                customerDevice: $this->commonMapper->mapCustomerDevice($paymentMethod->customerDevice),
                paymentChannel: PaymentChannel::ECOMMERCE,
            ),
            $paymentMethod instanceof PayPalPaymentMethodDto          => new PaymentMethodSpecificInput(
                redirectPaymentMethodSpecificInput: new RedirectPaymentMethodSpecificInput(
                    requiresApproval: AuthorizationMode::PreAuthorization === $paymentMethod->authorizationMode,
                    paymentProcessingToken: $paymentMethod->paymentProcessingToken,
                    reportingToken: $paymentMethod->reportingToken,
                    paymentProductId: $paymentMethod->paymentProductId(),
                    paymentProduct840SpecificInput: new RedirectPaymentProduct840SpecificInput(
                        addressSelectionAtPayPal: $paymentMethod->addressSelectionAtPayPal,
                        fraudNetId: $paymentMethod->fraudNetId,
                        javaScriptSdkFlow: $paymentMethod->javaScriptSdkFlow,
                        paymentId: $paymentMethod->paymentId,
                    ),
                    redirectionData: new RedirectionData($paymentMethod->returnUrl),
                ),
                customerDevice: $this->commonMapper->mapCustomerDevice($paymentMethod->customerDevice),
                paymentChannel: PaymentChannel::ECOMMERCE,
            ),
            $paymentMethod instanceof WeroPaymentMethodDto            => new PaymentMethodSpecificInput(
                redirectPaymentMethodSpecificInput: new RedirectPaymentMethodSpecificInput(
                    requiresApproval: AuthorizationMode::PreAuthorization === $paymentMethod->authorizationMode,
                    paymentProductId: $paymentMethod->paymentProductId(),
                    paymentProduct900SpecificInput: new RedirectPaymentProduct900SpecificInput(SdkCaptureTrigger::from($paymentMethod->captureTrigger->value)),
                    redirectionData: new RedirectionData($paymentMethod->returnUrl),
                ),
                customerDevice: $this->commonMapper->mapCustomerDevice($paymentMethod->customerDevice),
                paymentChannel: PaymentChannel::ECOMMERCE,
            ),
            $paymentMethod instanceof MobilePaymentMethodDto          => new PaymentMethodSpecificInput(
                mobilePaymentMethodSpecificInput: new MobilePaymentMethodSpecificInput(
                    paymentProductId: $paymentMethod->paymentProductId(),
                    authorizationMode: $this->mapAuthorizationMode($paymentMethod->authorizationMode),
                    encryptedPaymentData: $paymentMethod->encryptedPaymentData,
                    publicKeyHash: $paymentMethod->publicKeyHash,
                    ephemeralKey: $paymentMethod->ephemeralKey,
                    threeDSecure: null === $paymentMethod->returnUrl ? null : new \PayoneCommercePlatform\Sdk\Models\MobilePaymentThreeDSecure(redirectionData: new RedirectionData($paymentMethod->returnUrl)),
                    paymentProduct302SpecificInput: null === $paymentMethod->applePayToken ? null : new \PayoneCommercePlatform\Sdk\Models\PaymentProduct302SpecificInput(
                        integrationType: $paymentMethod->applePayToken->integrationType,
                        domainName: $paymentMethod->applePayToken->domainName,
                        displayName: $paymentMethod->applePayToken->displayName,
                        network: null === $paymentMethod->applePayToken->network ? null : \PayoneCommercePlatform\Sdk\Models\MobilePaymentNetwork::from($paymentMethod->applePayToken->network),
                        token: new \PayoneCommercePlatform\Sdk\Models\ApplePaymentDataTokenInformation(
                            $paymentMethod->applePayToken->version,
                            $paymentMethod->applePayToken->signature,
                            new \PayoneCommercePlatform\Sdk\Models\ApplePaymentDataTokenHeaderInformation(
                                $paymentMethod->applePayToken->transactionId,
                                $paymentMethod->applePayToken->applicationData,
                            ),
                        ),
                    ),
                ),
                customerDevice: $this->commonMapper->mapCustomerDevice($paymentMethod->customerDevice),
                paymentChannel: PaymentChannel::ECOMMERCE,
            ),
            $paymentMethod instanceof SepaDirectDebitPaymentMethodDto => new PaymentMethodSpecificInput(
                sepaDirectDebitPaymentMethodSpecificInput: new SepaDirectDebitPaymentMethodSpecificInput(
                    paymentProduct771SpecificInput: $this->mapSepaDetails($paymentMethod),
                    paymentProductId: $paymentMethod->paymentProductId(),
                ),
                customerDevice: $this->commonMapper->mapCustomerDevice($paymentMethod->customerDevice),
                paymentChannel: PaymentChannel::ECOMMERCE,
            ),
            $paymentMethod instanceof FinancingPaymentMethodDto       => new PaymentMethodSpecificInput(
                financingPaymentMethodSpecificInput: new FinancingPaymentMethodSpecificInput(
                    paymentProductId: $paymentMethod->paymentProductId(),
                    requiresApproval: $paymentMethod->requiresApproval,
                    paymentProduct3392SpecificInput: null === $paymentMethod->bankAccount ? null : new PaymentProduct3392SpecificInput($this->mapBankAccount($paymentMethod->bankAccount)),
                ),
                customerDevice: $this->commonMapper->mapCustomerDevice($paymentMethod->customerDevice),
                paymentChannel: PaymentChannel::ECOMMERCE,
            ),
            default                                                   => throw new PayoneMappingException(\sprintf('Unsupported payment method DTO "%s".', $paymentMethod::class)),
        };
    }

    public function mapComplete(CompletePaymentMethodDto $paymentMethod): CompletePaymentMethodSpecificInput
    {
        return match (true) {
            $paymentMethod instanceof PayPalCompletionDto      => new CompletePaymentMethodSpecificInput(
                paymentProduct840SpecificInput: new CompletePaymentProduct840SpecificInput(
                    CompletePaymentProduct840Action::CONFIRM_ORDER_STATUS,
                    $paymentMethod->javaScriptSdkFlow,
                ),
            ),
            $paymentMethod instanceof InstallmentCompletionDto => new CompletePaymentMethodSpecificInput(
                paymentProduct3391SpecificInput: new PaymentProduct3391SpecificInput(
                    $paymentMethod->installmentOptionId,
                    $this->mapBankAccount($paymentMethod->bankAccount),
                ),
            ),
            default                                            => throw new PayoneMappingException(\sprintf('Unsupported checkout completion DTO "%s".', $paymentMethod::class)),
        };
    }

    private function mapAuthorizationMode(AuthorizationMode $mode): SdkAuthorizationMode
    {
        return SdkAuthorizationMode::from($mode->value);
    }

    private function mapBankAccount(BankAccountDto $account): BankAccountInformation
    {
        return new BankAccountInformation(
            $account->iban,
            $account->bic,
            $account->accountHolder,
        );
    }

    private function mapSepaDetails(SepaDirectDebitPaymentMethodDto $paymentMethod): SepaDirectDebitPaymentProduct771SpecificInput|null
    {
        $mandate = null;

        if (null !== $paymentMethod->bankAccount && null !== $paymentMethod->uniqueMandateReference
            && null !== $paymentMethod->dateOfSignature
            && null !== $paymentMethod->creditorId) {
            $mandate = new ProcessingMandateInformation(
                $this->mapBankAccount($paymentMethod->bankAccount),
                MandateRecurrenceType::from($paymentMethod->recurrenceType->value),
                $paymentMethod->uniqueMandateReference,
                $paymentMethod->dateOfSignature,
                $paymentMethod->creditorId,
            );
        }

        if (null === $paymentMethod->existingUniqueMandateReference && null === $mandate) {
            return null;
        }

        return new SepaDirectDebitPaymentProduct771SpecificInput($paymentMethod->existingUniqueMandateReference, $mandate);
    }
}
