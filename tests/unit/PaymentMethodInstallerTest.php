<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Unit;

use NetInventors\PayoneCommercePlatform\Installer\PaymentMethodInstaller;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\InstallContext;
use Symfony\Component\DependencyInjection\ContainerInterface;

final class PaymentMethodInstallerTest extends TestCase
{
    /**
     * After a failed payment, Shopware's order edit page only offers methods with "after order" enabled.
     * Methods that work on an existing order must be offered there; invoice and the risk-checked BNPL
     * methods must not be retried on an existing order.
     */
    public function testAfterOrderPaymentIsEnabledForMethodsUsableOnExistingOrders(): void
    {
        $payloads   = [];
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('upsert')->willReturnCallback(
            function (array $data) use (&$payloads) {
                $payloads = $data;

                return $this->createStub(\Shopware\Core\Framework\DataAbstractionLayer\Event\EntityWrittenContainerEvent::class);
            },
        );
        $container = $this->createStub(ContainerInterface::class);
        $container->method('get')->willReturn($repository);
        $installer = new PaymentMethodInstaller($container, dirname(__DIR__, 2) . '/src', 'en-GB');

        $installer->upsertPaymentMethods(
            new InstallContext($this->createStub(Plugin::class), Context::createDefaultContext(), '6.7.0.0', '7.0.0', $this->createStub(\Shopware\Core\Framework\Migration\MigrationCollection::class)),
        );

        $afterOrder = array_column($payloads, 'afterOrderEnabled', 'technicalName');
        ksort($afterOrder);
        self::assertSame(
            [
                'pcp_apple_pay'            => true,
                'pcp_card'                 => true,
                'pcp_debit'                => true,
                'pcp_google_pay'           => true,
                'pcp_invoice'              => false,
                'pcp_paypal_v2'            => true,
                'pcp_secured_direct_debit' => false,
                'pcp_secured_invoice'      => false,
                'pcp_wero'                 => true,
            ],
            $afterOrder,
        );
    }
}
