<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Structural;

use NetInventors\PayoneCommercePlatform\Core\Payone\Adapter\Sdk\SdkApiClientFactory;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PayoneGatewayFactoryInterface;
use PayoneCommercePlatform\Sdk\ApiClient\BaseApiClient;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionNamedType;

final class PayoneApiClientCoverageTest extends TestCase
{
    public function testEverySdkApiClientIsCoveredByTheGatewayFactories(): void
    {
        $sdkFactory = new ReflectionClass(SdkApiClientFactory::class);
        $gatewayFactory = new ReflectionClass(PayoneGatewayFactoryInterface::class);

        $coveredApiClients = [];
        foreach ($sdkFactory->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
            if ('__construct' === $method->getName()) {
                continue;
            }

            $returnType = $method->getReturnType();
            self::assertInstanceOf(ReflectionNamedType::class, $returnType);
            self::assertFalse($returnType->isBuiltin());

            $coveredApiClients[] = $returnType->getName();
            self::assertTrue(
                $gatewayFactory->hasMethod($method->getName()),
                \sprintf('Gateway factory is missing method %s().', $method->getName()),
            );
        }

        $baseApiClient = new ReflectionClass(BaseApiClient::class);
        $directory = \dirname((string) $baseApiClient->getFileName());

        $sdkApiClients = [];
        foreach (\glob($directory . '/*ApiClient.php') ?: [] as $file) {
            $className = 'PayoneCommercePlatform\\Sdk\\ApiClient\\' . \basename($file, '.php');
            $reflection = new ReflectionClass($className);

            if ($reflection->isAbstract() || BaseApiClient::class === $className) {
                continue;
            }

            $sdkApiClients[] = $className;
        }

        \sort($coveredApiClients);
        \sort($sdkApiClients);

        self::assertSame(
            $sdkApiClients,
            $coveredApiClients,
            'Not every PAYONE SDK API client is represented by SdkApiClientFactory.',
        );
    }
}
