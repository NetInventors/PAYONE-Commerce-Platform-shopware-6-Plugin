<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Adapter\Sdk;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\ApiCredentialsDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\Environment;
use NetInventors\PayoneCommercePlatform\Core\Payone\Exception\PayoneConfigurationException;
use PayoneCommercePlatform\Sdk\ApiClient\AuthenticationApiClient;
use PayoneCommercePlatform\Sdk\ApiClient\CheckoutApiClient;
use PayoneCommercePlatform\Sdk\ApiClient\CommerceCaseApiClient;
use PayoneCommercePlatform\Sdk\ApiClient\OrderManagementCheckoutActionsApiClient;
use PayoneCommercePlatform\Sdk\ApiClient\PaymentExecutionApiClient;
use PayoneCommercePlatform\Sdk\ApiClient\PaymentInformationApiClient;
use PayoneCommercePlatform\Sdk\ApiClient\PaymentIntentApiClient;
use PayoneCommercePlatform\Sdk\CommunicatorConfiguration;

final class SdkApiClientFactory
{
    public function commerceCase(ApiCredentialsDto $credentials): CommerceCaseApiClient
    {
        return new CommerceCaseApiClient($this->createConfiguration($credentials));
    }

    public function checkout(ApiCredentialsDto $credentials): CheckoutApiClient
    {
        return new CheckoutApiClient($this->createConfiguration($credentials));
    }

    public function orderManagement(ApiCredentialsDto $credentials): OrderManagementCheckoutActionsApiClient
    {
        return new OrderManagementCheckoutActionsApiClient($this->createConfiguration($credentials));
    }

    public function authentication(ApiCredentialsDto $credentials): AuthenticationApiClient
    {
        return new AuthenticationApiClient($this->createConfiguration($credentials));
    }

    public function paymentExecution(ApiCredentialsDto $credentials): PaymentExecutionApiClient
    {
        return new PaymentExecutionApiClient($this->createConfiguration($credentials));
    }

    public function paymentInformation(ApiCredentialsDto $credentials): PaymentInformationApiClient
    {
        return new PaymentInformationApiClient($this->createConfiguration($credentials));
    }

    public function paymentIntent(ApiCredentialsDto $credentials): PaymentIntentApiClient
    {
        return new PaymentIntentApiClient($this->createConfiguration($credentials));
    }

    private function createConfiguration(ApiCredentialsDto $credentials): CommunicatorConfiguration
    {
        if ('' === $credentials->apiKey || '' === $credentials->apiSecret) {
            throw new PayoneConfigurationException('PAYONE API key and secret must not be empty.');
        }
        $hosts   = CommunicatorConfiguration::getPredefinedHosts();
        $hostKey = Environment::Test === $credentials->environment ? 'preprod' : 'prod';

        return new CommunicatorConfiguration(
            apiKey: $credentials->apiKey,
            apiSecret: $credentials->apiSecret,
            host: $hosts[$hostKey]['url'],
            integrator: 'NetInventors PayoneCommercePlatform',
            httpClient: new \GuzzleHttp\Client(
                [
                    'connect_timeout' => 5.0,
                    'timeout'         => 20.0,
                    'allow_redirects' => false,
                ],
            ),
        );
    }
}
