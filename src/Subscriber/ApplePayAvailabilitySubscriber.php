<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Subscriber;

use NetInventors\PayoneCommercePlatform\Integration\Security\AppleMerchantValidator;
use NetInventors\PayoneCommercePlatform\Provider\ApplePay\ApplePayBrowserSupport;
use NetInventors\PayoneCommercePlatform\Provider\ApplePay\PaymentMethod\ApplePayPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\ApplePay\Struct\ApplePayExtraConfig;
use NetInventors\PayoneCommercePlatform\Service\PaymentProfileResolver;
use Shopware\Storefront\Page\Account\Order\AccountEditOrderPageLoadedEvent;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPageLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Hides Apple Pay on the confirm and order edit pages when the browser cannot offer it or no merchant certificate
 * is set up, like the PayonePayment plugin. Runs before CheckoutSubscriber, so a hidden Apple Pay gets no
 * payment form either.
 */
final readonly class ApplePayAvailabilitySubscriber implements EventSubscriberInterface
{
    public function __construct(
        private PaymentProfileResolver $profiles,
        private AppleMerchantValidator $merchantValidator,
        private ApplePayBrowserSupport $browserSupport,
    ) {
    }

    #[\Override]
    public static function getSubscribedEvents(): array
    {
        return [
            CheckoutConfirmPageLoadedEvent::class  => ['filter', 10],
            AccountEditOrderPageLoadedEvent::class => ['filter', 10],
        ];
    }

    public function filter(CheckoutConfirmPageLoadedEvent|AccountEditOrderPageLoadedEvent $event): void
    {
        $page = $event->getPage();

        if (!$page->getPaymentMethods()->has(ApplePayPaymentMethod::UUID)) {
            return;
        }
        $userAgent = $event->getRequest()->headers->get('User-Agent');

        if ($this->browserSupport->supports($userAgent) && $this->isConfigured($event)) {
            return;
        }

        $paymentMethods = clone $page->getPaymentMethods();
        $paymentMethods->remove(ApplePayPaymentMethod::UUID);
        $page->setPaymentMethods($paymentMethods);
    }

    private function isConfigured(CheckoutConfirmPageLoadedEvent|AccountEditOrderPageLoadedEvent $event): bool
    {
        $context = $event->getSalesChannelContext();
        $profile = $this->profiles->resolveProfile(
            ApplePayPaymentMethod::UUID,
            $context->getSalesChannelId(),
            $context->getContext(),
        );
        $config = $this->profiles->resolveEffectiveConfig(
            ApplePayPaymentMethod::UUID,
            $context->getSalesChannelId(),
            $context->getContext(),
        )?->getExtraConfig();

        return null !== $profile && $config instanceof ApplePayExtraConfig
            && $this->merchantValidator->isConfigured($config, $profile->getId());
    }
}
