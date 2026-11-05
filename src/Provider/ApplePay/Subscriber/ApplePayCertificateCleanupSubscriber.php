<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Provider\ApplePay\Subscriber;

use PayoneCommercePlatform\Shopware6\Core\Content\PaymentProfile\PaymentProfileDefinition;
use PayoneCommercePlatform\Shopware6\Provider\ApplePay\ApplePayCertificateStore;
use Shopware\Core\Framework\DataAbstractionLayer\Event\EntityDeletedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * A deleted profile must not leave its Apple Pay certificate and key behind in the private filesystem.
 */
final readonly class ApplePayCertificateCleanupSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private ApplePayCertificateStore $certificates,
    ) {
    }

    #[\Override]
    public static function getSubscribedEvents(): array
    {
        return [PaymentProfileDefinition::ENTITY_NAME . '.deleted' => 'cleanup'];
    }

    public function cleanup(EntityDeletedEvent $event): void
    {
        foreach ($event->getIds() as $profileId) {
            if (is_string($profileId)) {
                $this->certificates->deleteAll($profileId);
            }
        }
    }
}
