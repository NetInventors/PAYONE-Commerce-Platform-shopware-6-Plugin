<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Structural;

use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\AuthenticationGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\CheckoutGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\CommerceCaseGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\OrderManagementGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PaymentExecutionGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PaymentInformationGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PaymentIntentGatewayInterface;
use PayoneCommercePlatform\Sdk\ApiClient\AuthenticationApiClient;
use PayoneCommercePlatform\Sdk\ApiClient\CheckoutApiClient;
use PayoneCommercePlatform\Sdk\ApiClient\CommerceCaseApiClient;
use PayoneCommercePlatform\Sdk\ApiClient\OrderManagementCheckoutActionsApiClient;
use PayoneCommercePlatform\Sdk\ApiClient\PaymentExecutionApiClient;
use PayoneCommercePlatform\Sdk\ApiClient\PaymentInformationApiClient;
use PayoneCommercePlatform\Sdk\ApiClient\PaymentIntentApiClient;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionMethod;

final class PayoneApiEndpointCoverageTest extends TestCase
{
    /**
     * @param class-string $apiClient
     * @param class-string $gatewayInterface
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('apiClientProvider')]
    public function testEverySdkEndpointHasAGatewayMethod(string $apiClient, string $gatewayInterface): void
    {
        $apiClientReflection = new ReflectionClass($apiClient);
        $gatewayReflection   = new ReflectionClass($gatewayInterface);
        $sdkEndpoints        = \array_filter(
            $apiClientReflection->getMethods(ReflectionMethod::IS_PUBLIC),
            static fn (ReflectionMethod $method): bool => $method->getDeclaringClass()->getName() === $apiClient,
        );
        self::assertCount(
            \count($sdkEndpoints),
            $gatewayReflection->getMethods(),
            \sprintf(
                '%s does not cover all public endpoints of %s.',
                $gatewayInterface,
                $apiClient,
            ),
        );
    }

    /** @return iterable<string, array{class-string, class-string}> */
    public static function apiClientProvider(): iterable
    {
        yield 'authentication' => [AuthenticationApiClient::class, AuthenticationGatewayInterface::class];
        yield 'checkout' => [CheckoutApiClient::class, CheckoutGatewayInterface::class];
        yield 'commerce case' => [CommerceCaseApiClient::class, CommerceCaseGatewayInterface::class];
        yield 'order management' => [
            OrderManagementCheckoutActionsApiClient::class,
            OrderManagementGatewayInterface::class,
        ];
        yield 'payment execution' => [PaymentExecutionApiClient::class, PaymentExecutionGatewayInterface::class];
        yield 'payment information' => [PaymentInformationApiClient::class, PaymentInformationGatewayInterface::class];
        yield 'payment intent' => [PaymentIntentApiClient::class, PaymentIntentGatewayInterface::class];
    }
}
