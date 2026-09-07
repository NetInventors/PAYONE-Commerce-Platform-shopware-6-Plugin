<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Content\PaymentProfile;

use Shopware\Core\Framework\DataAbstractionLayer\EntityCollection;

/**
 * @extends EntityCollection<PaymentProfileEntity>
 */
final class PaymentProfileCollection extends EntityCollection
{
    #[\Override]
    protected function getExpectedClass(): string
    {
        return PaymentProfileEntity::class;
    }
}
