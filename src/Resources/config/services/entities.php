<?php

declare(strict_types=1);

use NetInventors\PayoneCommercePlatform\Core\Content\Log\PayoneCommercePlatformLogDefinition;
use NetInventors\PayoneCommercePlatform\Core\Content\PaymentProfile\PaymentProfileDefinition;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->set(PayoneCommercePlatformLogDefinition::class)
        ->tag('shopware.entity.definition', [ 'entity' => 'payone_commerce_platform_log' ]);

    $services->set(PaymentProfileDefinition::class)
        ->tag('shopware.entity.definition', [ 'entity' => 'payone_commerce_platform_payment_profile' ]);
};
