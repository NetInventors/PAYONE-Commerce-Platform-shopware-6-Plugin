<?php

declare(strict_types=1);

use NetInventors\PayoneCommercePlatform\Controller\ApplePayCertificateController;
use NetInventors\PayoneCommercePlatform\Controller\TestConnectionController;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PayoneGatewayFactoryInterface;
use NetInventors\PayoneCommercePlatform\Integration\Logging\ApiAudit;
use NetInventors\PayoneCommercePlatform\Provider\ApplePay\ApplePayCertificateStore;
use NetInventors\PayoneCommercePlatform\Service\PaymentProfileResolver;
use NetInventors\PayoneCommercePlatform\Service\PluginConfigFactory;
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
