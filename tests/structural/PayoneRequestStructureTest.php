<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\structural;

use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\AuthenticationGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\CheckoutGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\CommerceCaseGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\OrderManagementGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PaymentExecutionGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PaymentInformationGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PaymentIntentGatewayInterface;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionNamedType;

final class PayoneRequestStructureTest extends TestCase
{
    public function testEveryGatewayEndpointUsesItsOwnRequestObject(): void
    {
        $requestClasses = [];

        foreach ($this->gatewayInterfaces() as $gatewayInterface) {
            $reflection = new ReflectionClass($gatewayInterface);

            foreach ($reflection->getMethods() as $method) {
                self::assertCount(1, $method->getParameters(), \sprintf(
                    '%s::%s() must accept exactly one endpoint request object.',
                    $gatewayInterface,
                    $method->getName(),
                ));

                $type = $method->getParameters()[0]->getType();
                self::assertInstanceOf(ReflectionNamedType::class, $type);
                self::assertFalse($type->isBuiltin());

                $requestClass = $type->getName();
                self::assertStringStartsWith(
                    'NetInventors\\PayoneCommercePlatform\\Core\\Payone\\Request\\',
                    $requestClass,
                );
                self::assertNotContains(
                    $requestClass,
                    $requestClasses,
                    \sprintf('%s is reused by more than one gateway endpoint.', $requestClass),
                );

                $requestClasses[] = $requestClass;
            }
        }
    }

    /** @return list<class-string> */
    private function gatewayInterfaces(): array
    {
        return [
            AuthenticationGatewayInterface::class,
            CheckoutGatewayInterface::class,
            CommerceCaseGatewayInterface::class,
            OrderManagementGatewayInterface::class,
            PaymentExecutionGatewayInterface::class,
            PaymentInformationGatewayInterface::class,
            PaymentIntentGatewayInterface::class,
        ];
    }
}
