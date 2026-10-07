<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Adapter\Sdk;

use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\ApiCredentialsProviderInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\AuthenticationGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\CheckoutGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\CommerceCaseGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\OrderManagementGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PaymentExecutionGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PaymentInformationGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PaymentIntentGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PayoneGatewayFactoryInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\ApiCredentialsDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CheckoutSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CommerceCaseSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\OrderManagementSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentExecutionSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentInformationSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentIntentSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PayoneErrorMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\SdkQueryMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\SdkResponseMapper;

final readonly class PayoneGatewayFactory implements PayoneGatewayFactoryInterface
{
    public function __construct(
        private SdkApiClientFactory $clientFactory,
        private ApiCredentialsProviderInterface $credentialsProvider,
        private CommerceCaseSdkMapper $commerceCaseMapper,
        private CheckoutSdkMapper $checkoutMapper,
        private OrderManagementSdkMapper $orderManagementMapper,
        private PaymentExecutionSdkMapper $paymentExecutionMapper,
        private PaymentInformationSdkMapper $paymentInformationMapper,
        private PaymentIntentSdkMapper $paymentIntentMapper,
        private SdkQueryMapper $queryMapper,
        private SdkResponseMapper $responseMapper,
        private PayoneErrorMapper $errorMapper,
    ) {
    }

    #[\Override]
    public function forCredentials(ApiCredentialsDto $credentials): PayoneGatewayFactoryInterface
    {
        return new self(
            $this->clientFactory,
            new class($credentials) implements ApiCredentialsProviderInterface {
                public function __construct(
                    private readonly ApiCredentialsDto $credentials,
                ) {
                }

                #[\Override]
                public function get(string|null $salesChannelId = null): ApiCredentialsDto
                {
                    return $this->credentials;
                }
            },
            $this->commerceCaseMapper,
            $this->checkoutMapper,
            $this->orderManagementMapper,
            $this->paymentExecutionMapper,
            $this->paymentInformationMapper,
            $this->paymentIntentMapper,
            $this->queryMapper,
            $this->responseMapper,
            $this->errorMapper,
        );
    }

    #[\Override]
    public function commerceCase(string|null $salesChannelId = null): CommerceCaseGatewayInterface
    {
        $credentials = $this->credentialsProvider->get($salesChannelId);

        return new PayoneCommerceCaseGateway(
            $this->clientFactory->commerceCase($credentials),
            $this->commerceCaseMapper,
            $this->queryMapper,
            $this->responseMapper,
            $this->errorMapper,
        );
    }

    #[\Override]
    public function checkout(string|null $salesChannelId = null): CheckoutGatewayInterface
    {
        $credentials = $this->credentialsProvider->get($salesChannelId);

        return new PayoneCheckoutGateway(
            $this->clientFactory->checkout($credentials),
            $this->checkoutMapper,
            $this->queryMapper,
            $this->responseMapper,
            $this->errorMapper,
        );
    }

    #[\Override]
    public function orderManagement(string|null $salesChannelId = null): OrderManagementGatewayInterface
    {
        $credentials = $this->credentialsProvider->get($salesChannelId);

        return new PayoneOrderManagementGateway(
            $this->clientFactory->orderManagement($credentials),
            $this->orderManagementMapper,
            $this->responseMapper,
            $this->errorMapper,
        );
    }

    #[\Override]
    public function authentication(string|null $salesChannelId = null): AuthenticationGatewayInterface
    {
        return $this->authenticationByCredentials($this->credentialsProvider->get($salesChannelId));
    }

    #[\Override]
    public function paymentExecution(string|null $salesChannelId = null): PaymentExecutionGatewayInterface
    {
        $credentials = $this->credentialsProvider->get($salesChannelId);

        return new PayonePaymentExecutionGateway(
            $this->clientFactory->paymentExecution($credentials),
            $this->paymentExecutionMapper,
            $this->responseMapper,
            $this->errorMapper,
        );
    }

    #[\Override]
    public function paymentInformation(string|null $salesChannelId = null): PaymentInformationGatewayInterface
    {
        $credentials = $this->credentialsProvider->get($salesChannelId);

        return new PayonePaymentInformationGateway(
            $this->clientFactory->paymentInformation($credentials),
            $this->paymentInformationMapper,
            $this->responseMapper,
            $this->errorMapper,
        );
    }

    #[\Override]
    public function paymentIntent(string|null $salesChannelId = null): PaymentIntentGatewayInterface
    {
        $credentials = $this->credentialsProvider->get($salesChannelId);

        return new PayonePaymentIntentGateway(
            $this->clientFactory->paymentIntent($credentials),
            $this->paymentIntentMapper,
            $this->responseMapper,
            $this->errorMapper,
        );
    }

    #[\Override]
    public function authenticationByCredentials(ApiCredentialsDto $credentials): AuthenticationGatewayInterface
    {
        return new PayoneAuthenticationGateway(
            $this->clientFactory->authentication($credentials),
            $this->responseMapper,
            $this->errorMapper,
        );
    }
}
