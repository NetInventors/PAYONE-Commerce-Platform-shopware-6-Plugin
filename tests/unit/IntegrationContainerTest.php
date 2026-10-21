<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Unit;

use Doctrine\DBAL\Connection;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentOrchestrator;
use NetInventors\PayoneCommercePlatform\PaymentMethod\PcpPaymentMethodRegistry;
use NetInventors\PayoneCommercePlatform\PaymentMethod\PcpPaymentMethodRegistryFactory;
use NetInventors\PayoneCommercePlatform\Service\PaymentProfileResolver;
use NetInventors\PayoneCommercePlatform\Service\PluginConfigFactory;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\System\StateMachine\StateMachineRegistry;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;

final class IntegrationContainerTest extends TestCase
{
    public function testAllPaymentHandlersAndIntegrationServicesCompile(): void
    {
        $root      = dirname(__DIR__, 2);
        $container = new ContainerBuilder();
        $container->setParameter('kernel.project_dir', $root);

        foreach ([
            Connection::class,
            SystemConfigService::class,
            RequestStack::class,
            StateMachineRegistry::class,
            RouterInterface::class,
            \Symfony\Contracts\HttpClient\HttpClientInterface::class,
        ] as $class) {
            $container->register($class, $class)->setSynthetic(true)->setPublic(true);
        }

        foreach ([
            'order_transaction.repository',
            'scheduled_task.repository',
            'order_delivery.repository',
            'payone_commerce_platform_payment_profile.repository',
        ] as $id) {
            $container->register($id, EntityRepository::class)->setSynthetic(true)->setPublic(true);
        }
        $container->register('serializer', \Symfony\Component\Serializer\Serializer::class)->setSynthetic(true)->setPublic(true);
        $container->register('validator', \Symfony\Component\Validator\Validator\ValidatorInterface::class)->setSynthetic(true)->setPublic(true);
        $container->register('monolog.logger.payone_commerce_platform', LoggerInterface::class)->setSynthetic(true)->setPublic(true);
        $container->register('shopware.filesystem.private', \League\Flysystem\FilesystemOperator::class)->setSynthetic(true)->setPublic(true);
        $container->register(
            'service_container',
            \Symfony\Component\DependencyInjection\ContainerInterface::class,
        )->setSynthetic(true)->setPublic(true);
        $container->registerForAutoconfiguration(EventSubscriberInterface::class)->addTag('kernel.event_subscriber');
        $container->register(PluginConfigFactory::class)->setArguments(
            [
                new \Symfony\Component\DependencyInjection\Reference(SystemConfigService::class),
                new \Symfony\Component\DependencyInjection\Reference(RequestStack::class),
            ],
        );
        $container->register(PcpPaymentMethodRegistry::class)->setFactory([PcpPaymentMethodRegistryFactory::class, 'create'])->setArguments([$root . '/src']);
        $container->register(PaymentProfileResolver::class)->setArguments(
            [
                new \Symfony\Component\DependencyInjection\Reference('payone_commerce_platform_payment_profile.repository'),
                new \Symfony\Component\DependencyInjection\Reference(PluginConfigFactory::class),
                new \Symfony\Component\DependencyInjection\Reference(PcpPaymentMethodRegistry::class),
            ],
        );
        $loader = new PhpFileLoader($container, new FileLocator($root . '/src/Resources/config/services'));
        $loader->load('payone.php');
        $loader->load('integration.php');
        $handlerIds = array_keys($container->findTaggedServiceIds('shopware.payment.method'));
        self::assertCount(8, $handlerIds);

        foreach ($handlerIds as $id) {
            $container->getDefinition($id)->setPublic(true);
        }
        $container->getDefinition(PaymentOrchestrator::class)->setPublic(true);
        $container->compile();
        self::assertTrue($container->has(PaymentOrchestrator::class));

        foreach ($handlerIds as $id) {
            self::assertTrue($container->has($id));
        }
    }
}
