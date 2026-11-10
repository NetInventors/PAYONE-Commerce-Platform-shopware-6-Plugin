<?php

declare(strict_types=1);

use PayoneCommercePlatform\Shopware6\Controller\OrderPaymentController;
use PayoneCommercePlatform\Shopware6\Controller\PaymentReturnController;
use PayoneCommercePlatform\Shopware6\Controller\StorefrontPaymentController;
use PayoneCommercePlatform\Shopware6\Controller\WebhookController;
use PayoneCommercePlatform\Shopware6\Integration\Aftersales;
use PayoneCommercePlatform\Shopware6\Integration\Logging\ApiAudit;
use PayoneCommercePlatform\Shopware6\Integration\Logging\HttpExchangeRecorder;
use PayoneCommercePlatform\Shopware6\Integration\Payment;
use PayoneCommercePlatform\Shopware6\Integration\Persistence\AftersalesQueueStore;
use PayoneCommercePlatform\Shopware6\Integration\Persistence\OperationStore;
use PayoneCommercePlatform\Shopware6\Integration\Persistence\TransactionStore;
use PayoneCommercePlatform\Shopware6\Integration\Security;
use PayoneCommercePlatform\Shopware6\Integration\Serialization\JsonSerializer;
use PayoneCommercePlatform\Shopware6\Integration\Storefront\CheckoutOptions;
use PayoneCommercePlatform\Shopware6\Integration\Storefront\StorefrontPaymentAccess;
use PayoneCommercePlatform\Shopware6\Integration\Webhook\WebhookProcessor;
use PayoneCommercePlatform\Shopware6\ScheduledTask\SyncPaymentsTask;
use PayoneCommercePlatform\Shopware6\ScheduledTask\SyncPaymentsTaskHandler;
use PayoneCommercePlatform\Shopware6\Subscriber\AftersalesSubscriber;
use PayoneCommercePlatform\Shopware6\Subscriber\CheckoutSubscriber;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_locator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()->defaults()->autowire()->autoconfigure();
    $services->set(JsonSerializer::class)->arg('$serializer', service('serializer'))->arg('$decoder', service('serializer'));
    $services->set(OperationStore::class);
    $services->set(AftersalesQueueStore::class);
    $services->set(TransactionStore::class);
    $services->set(Security\SensitiveDataSanitizer::class);
    $services->set(Security\WebhookSignature::class);
    $services->set(Security\StorefrontGuard::class);
    $services->set(Security\WebhookKeyResolver::class);
    // Shared by the SDK HTTP middleware and ApiAudit, so both must use this one instance.
    $services->set(HttpExchangeRecorder::class);
    $services->set(ApiAudit::class)
        ->arg('$logger', service('monolog.logger.payone_commerce_platform'))
        ->arg('$exchanges', service(HttpExchangeRecorder::class));
    $services->set(Payment\PaymentSettings::class);
    $services->set(Payment\PaymentInputValidator::class)->arg('$validator', service('validator'));
    // The payment handlers themselves are registered per provider in provider.php.
    $services->set(Payment\PaymentHandlerServices::class)
        ->arg('$logger', service('monolog.logger.payone_commerce_platform'));
    $services->set(Payment\PaymentHandlerLocator::class)
        ->arg('$handlers', tagged_locator('payone_commerce_platform.payment_handler'));

    $services->set(Payment\OrderSnapshotBuilder::class)->arg('$transactions', service('order_transaction.repository'));
    $services->set(Payment\PaymentGatewayProvider::class);
    $services->set(Payment\CheckoutSynchronizer::class);
    $services->set(Payment\TransactionStateSynchronizer::class)->arg('$logger', service('monolog.logger.payone_commerce_platform'));
    $services->set(Aftersales\DeliveryAftersalesResolver::class)
        ->arg('$deliveries', service('order_delivery.repository'));
    $services->set(Aftersales\PickupStateSynchronizer::class)
        ->arg('$deliveries', service('order_delivery.repository'));
    $services->set(Aftersales\OperationReconciler::class);
    $services->set(Aftersales\AftersalesItemSelector::class);
    $services->set(Aftersales\AftersalesOperationFactory::class);
    $services->set(Payment\PaymentOrchestrator::class);
    $services->set(Aftersales\AftersalesService::class);
    $services->set(Aftersales\AftersalesQueue::class)->arg('$logger', service('monolog.logger.payone_commerce_platform'));
    $services->set(CheckoutOptions::class);
    $services->set(StorefrontPaymentAccess::class);
    $services->set(\PayoneCommercePlatform\Shopware6\Integration\Storefront\StorefrontThrottle::class)
        ->arg('$cache', service('cache.rate_limiter'));
    $services->set(CheckoutSubscriber::class)->arg('$logger', service('monolog.logger.payone_commerce_platform'));
    $services->set(\PayoneCommercePlatform\Shopware6\Subscriber\PaymentStatusSubscriber::class);
    $services->set(AftersalesSubscriber::class);
    $services->set(WebhookProcessor::class)->arg('$logger', service('monolog.logger.payone_commerce_platform'));

    foreach ([
        OrderPaymentController::class,
        PaymentReturnController::class,
        StorefrontPaymentController::class,
        WebhookController::class,
    ] as $controller) {
        $services->set($controller)->public()->call('setContainer', [service('service_container')]);
    }
    $services->set(SyncPaymentsTask::class)->tag('shopware.scheduled.task');
    $services->set(SyncPaymentsTaskHandler::class)->arg('$scheduledTasks', service('scheduled_task.repository'))->arg('$logger', service('monolog.logger.payone_commerce_platform'));
};
