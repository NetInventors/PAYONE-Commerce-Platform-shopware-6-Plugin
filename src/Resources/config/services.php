<?php

declare(strict_types=1);

use Doctrine\DBAL\Connection;
use NetInventors\PayoneCommercePlatform\Integration\Serialization\JsonSerializer;
use NetInventors\PayoneCommercePlatform\Monolog\DatabaseHandler;
use NetInventors\PayoneCommercePlatform\PaymentMethod\PcpPaymentMethodRegistry;
use NetInventors\PayoneCommercePlatform\PaymentMethod\PcpPaymentMethodRegistryServiceFactory;
use NetInventors\PayoneCommercePlatform\Service\PaymentProfileResolver;
use NetInventors\PayoneCommercePlatform\Service\PluginConfigFactory;
use NetInventors\PayoneCommercePlatform\Struct\PluginConfigStructInterface;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $container->import('services/parameters.php');
    $container->import('services/monolog.php');
    $container->import('services/scheduled_task.php');
    $container->import('services/entities.php');
    $container->import('services/controller.php');
    $container->import('services/payone.php');
    $container->import('services/integration.php');
    $services = $container->services();
    $services->set(PluginConfigFactory::class)->tag('kernel.reset', ['method' => 'reset'])->args([service(SystemConfigService::class), service('request_stack')]);
    $services->set(PcpPaymentMethodRegistry::class)->factory([PcpPaymentMethodRegistryServiceFactory::class, 'create']);
    $services->set(PaymentProfileResolver::class)->args(
        [
            service('payone_commerce_platform_payment_profile.repository'),
            service(PluginConfigFactory::class),
            service(PcpPaymentMethodRegistry::class),
        ],
    );
    $services->set('payone_commerce_platform.plugin_config', PluginConfigStructInterface::class)->lazy()->factory([service(PluginConfigFactory::class), 'create'])->tag('proxy', ['interface' => PluginConfigStructInterface::class]);
    $services->set(DatabaseHandler::class)->args(
        [
            service('request_stack'),
            service(Connection::class),
            service(PluginConfigFactory::class),
            service(JsonSerializer::class),
            service(\NetInventors\PayoneCommercePlatform\Integration\Security\SensitiveDataSanitizer::class),
            param('payone_commerce_platform_log_level'),
        ],
    );
};
