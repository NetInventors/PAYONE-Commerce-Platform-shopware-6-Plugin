<?php

declare(strict_types=1);

use Doctrine\DBAL\Connection;
use PayoneCommercePlatform\Shopware6\ScheduledTask\CleanLogTask;
use PayoneCommercePlatform\Shopware6\ScheduledTask\CleanLogTaskHandler;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    // autoconfigure() is required for #[AsMessageHandler] on the task handlers to be picked up.
    $services = $container->services()->defaults()->autoconfigure();

    $services->set(CleanLogTask::class)
        ->tag('shopware.scheduled.task');

    $services->set(CleanLogTaskHandler::class)
        ->args([
            service('scheduled_task.repository'),
            service('payone_commerce_platform_log.repository'),
            service('payone_commerce_platform.plugin_config'),
            service('monolog.logger.payone_commerce_platform'),
            service(Connection::class),
        ]);
};
