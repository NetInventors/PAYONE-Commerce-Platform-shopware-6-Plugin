<?php

declare(strict_types=1);

use NetInventors\PayoneCommercePlatform\Core\Payone\Adapter\Sdk\PayoneGatewayFactory;
use NetInventors\PayoneCommercePlatform\Core\Payone\Adapter\Sdk\SdkApiClientFactory;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\ApiCredentialsProviderInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PayoneGatewayFactoryInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CheckoutSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CommerceCaseSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CommonSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\OrderManagementSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PayoneErrorMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentExecutionSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentInformationSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentIntentSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentMethodSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\SdkQueryMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\SdkResponseMapper;
use NetInventors\PayoneCommercePlatform\Integration\Logging\HttpExchangeRecorder;
use NetInventors\PayoneCommercePlatform\Service\PayoneApiCredentialsProvider;
use NetInventors\PayoneCommercePlatform\Service\PluginConfigFactory;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(CommonSdkMapper::class);

    $services->set(PaymentMethodSdkMapper::class)
        ->args([ service(CommonSdkMapper::class) ]);

    $services->set(CheckoutSdkMapper::class)
        ->args([ service(CommonSdkMapper::class), service(PaymentMethodSdkMapper::class) ]);

    $services->set(CommerceCaseSdkMapper::class)
        ->args([ service(CommonSdkMapper::class), service(CheckoutSdkMapper::class) ]);

    $services->set(OrderManagementSdkMapper::class)
        ->args([ service(CommonSdkMapper::class), service(PaymentMethodSdkMapper::class) ]);

    $services->set(PaymentExecutionSdkMapper::class)
        ->args([ service(CommonSdkMapper::class), service(PaymentMethodSdkMapper::class) ]);

    $services->set(PaymentInformationSdkMapper::class);

    $services->set(PaymentIntentSdkMapper::class)
        ->args([ service(CommonSdkMapper::class) ]);

    $services->set(SdkQueryMapper::class);
    $services->set(SdkResponseMapper::class);
    $services->set(PayoneErrorMapper::class);
    $services->set(SdkApiClientFactory::class)
        ->args([ service(HttpExchangeRecorder::class) ]);

    $services->set(PayoneApiCredentialsProvider::class)
        ->args([ service(PluginConfigFactory::class) ]);

    $services->alias(ApiCredentialsProviderInterface::class, PayoneApiCredentialsProvider::class);

    $services->set(PayoneGatewayFactory::class)
        ->args([
            service(SdkApiClientFactory::class),
            service(ApiCredentialsProviderInterface::class),
            service(CommerceCaseSdkMapper::class),
            service(CheckoutSdkMapper::class),
            service(OrderManagementSdkMapper::class),
            service(PaymentExecutionSdkMapper::class),
            service(PaymentInformationSdkMapper::class),
            service(PaymentIntentSdkMapper::class),
            service(SdkQueryMapper::class),
            service(SdkResponseMapper::class),
            service(PayoneErrorMapper::class),
        ]);

    $services->alias(PayoneGatewayFactoryInterface::class, PayoneGatewayFactory::class);
};
