<?php

declare(strict_types=1);

use NetInventors\PayoneCommercePlatform\Controller\AppleDomainAssociationController;
use NetInventors\PayoneCommercePlatform\Controller\OrderPaymentController;
use NetInventors\PayoneCommercePlatform\Controller\PaymentReturnController;
use NetInventors\PayoneCommercePlatform\Controller\StorefrontPaymentController;
use NetInventors\PayoneCommercePlatform\Controller\WebhookController;
use NetInventors\PayoneCommercePlatform\Integration\Aftersales;
use NetInventors\PayoneCommercePlatform\Integration\Logging\ApiAudit;
use NetInventors\PayoneCommercePlatform\Integration\Logging\HttpExchangeRecorder;
use NetInventors\PayoneCommercePlatform\Integration\Payment;
use NetInventors\PayoneCommercePlatform\Integration\Persistence\AftersalesQueueStore;
use NetInventors\PayoneCommercePlatform\Integration\Persistence\OperationStore;
use NetInventors\PayoneCommercePlatform\Integration\Persistence\TransactionStore;
use NetInventors\PayoneCommercePlatform\Integration\Security;
use NetInventors\PayoneCommercePlatform\Integration\Serialization\JsonSerializer;
use NetInventors\PayoneCommercePlatform\Integration\Storefront\CheckoutOptions;
use NetInventors\PayoneCommercePlatform\Integration\Webhook\WebhookProcessor;
use NetInventors\PayoneCommercePlatform\PaymentMethod\PcpPaymentMethodRegistryFactory;
use NetInventors\PayoneCommercePlatform\ScheduledTask\SyncPaymentsTask;
use NetInventors\PayoneCommercePlatform\ScheduledTask\SyncPaymentsTaskHandler;
use NetInventors\PayoneCommercePlatform\Subscriber\AftersalesSubscriber;
use NetInventors\PayoneCommercePlatform\Subscriber\CheckoutSubscriber;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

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
    $services->set(\NetInventors\PayoneCommercePlatform\Provider\ApplePay\ApplePayCertificateStore::class)
        ->arg('$privateFilesystem', service('shopware.filesystem.private'));
    $services->set(Security\AppleMerchantValidator::class);
    // Shared by the SDK HTTP middleware and ApiAudit, so both must use this one instance.
    $services->set(HttpExchangeRecorder::class);
    $services->set(ApiAudit::class)
        ->arg('$logger', service('monolog.logger.payone_commerce_platform'))
        ->arg('$exchanges', service(HttpExchangeRecorder::class));
    $services->set(Payment\PaymentSettings::class);
    $services->set(Payment\PaymentInputValidator::class)->arg('$validator', service('validator'));
    $services->set(Payment\BnplInputValidator::class);

    foreach ([
        Payment\Method\CardPaymentMethodHandler::class,
        Payment\Method\PayPalPaymentMethodHandler::class,
        Payment\Method\WeroPaymentMethodHandler::class,
        Payment\Method\GooglePayPaymentMethodHandler::class,
        Payment\Method\ApplePayPaymentMethodHandler::class,
        Payment\Method\SepaDebitPaymentMethodHandler::class,
        Payment\Method\SecuredDirectDebitPaymentMethodHandler::class,
        Payment\Method\SecuredInvoicePaymentMethodHandler::class,
    ] as $paymentMethodHandler) {
        $services->set($paymentMethodHandler)->tag('payone_commerce_platform.payment_method_handler');
    }

    $services->set(Payment\PaymentMethodBuilder::class)
        ->arg('$handlers', tagged_iterator('payone_commerce_platform.payment_method_handler'));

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
    $services->set(CheckoutSubscriber::class)->arg('$logger', service('monolog.logger.payone_commerce_platform'));
    $services->set(\NetInventors\PayoneCommercePlatform\Subscriber\PaymentStatusSubscriber::class);
    $services->set(AftersalesSubscriber::class);
    $services->set(\NetInventors\PayoneCommercePlatform\Provider\ApplePay\ApplePayDomainAssociation::class);
    $services->set(\NetInventors\PayoneCommercePlatform\Provider\ApplePay\ApplePayBrowserSupport::class);
    $services->set(\NetInventors\PayoneCommercePlatform\Subscriber\ApplePayAvailabilitySubscriber::class);
    $services->set(\NetInventors\PayoneCommercePlatform\Subscriber\ApplePayCertificateCleanupSubscriber::class);
    $services->set(\NetInventors\PayoneCommercePlatform\Provider\Wero\WeroAvailability::class);
    $services->set(\NetInventors\PayoneCommercePlatform\Subscriber\WeroAvailabilitySubscriber::class);
    $services->set(WebhookProcessor::class)->arg('$logger', service('monolog.logger.payone_commerce_platform'));

    foreach ([
        AppleDomainAssociationController::class,
        OrderPaymentController::class,
        PaymentReturnController::class,
        StorefrontPaymentController::class,
        WebhookController::class,
    ] as $controller) {
        $services->set($controller)->public()->call('setContainer', [service('service_container')]);
    }
    $services->set(SyncPaymentsTask::class)->tag('shopware.scheduled.task');
    $services->set(SyncPaymentsTaskHandler::class)->arg('$scheduledTasks', service('scheduled_task.repository'))->arg('$logger', service('monolog.logger.payone_commerce_platform'));

    foreach (PcpPaymentMethodRegistryFactory::create(dirname(__DIR__, 3)) as $method) {
        $services->set($method->getPaymentHandlerClassName())
            ->arg('$logger', service('monolog.logger.payone_commerce_platform'))
            ->tag('shopware.payment.method');
    }
};
