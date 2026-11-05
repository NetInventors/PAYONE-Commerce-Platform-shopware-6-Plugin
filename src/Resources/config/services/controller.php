<?php

declare(strict_types=1);

use PayoneCommercePlatform\Shopware6\Controller\ApplePayCertificateController;
use PayoneCommercePlatform\Shopware6\Controller\TestConnectionController;
use PayoneCommercePlatform\Shopware6\Core\Payone\Contract\PayoneGatewayFactoryInterface;
use PayoneCommercePlatform\Shopware6\Integration\Logging\ApiAudit;
use PayoneCommercePlatform\Shopware6\Provider\ApplePay\ApplePayCertificateStore;
use PayoneCommercePlatform\Shopware6\Service\PaymentProfileResolver;
use PayoneCommercePlatform\Shopware6\Service\PluginConfigFactory;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set(TestConnectionController::class)
        ->public()
        ->call('setContainer', [ service('service_container') ])
        ->args([
            service(PaymentProfileResolver::class),
            service(PluginConfigFactory::class),
            service('payone_commerce_platform_payment_profile.repository'),
            service('monolog.logger.payone_commerce_platform'),
            service(PayoneGatewayFactoryInterface::class),
            service(ApiAudit::class),
        ])
        ->set(ApplePayCertificateController::class)
        ->public()
        ->args([
            service('payone_commerce_platform_payment_profile.repository'),
            service(ApplePayCertificateStore::class),
        ]);
};
