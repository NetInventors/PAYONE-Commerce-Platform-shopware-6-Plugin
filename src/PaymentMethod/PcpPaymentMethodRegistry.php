<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\PaymentMethod;

use Shopware\Core\Framework\Struct\Collection;

/**
 * @extends Collection<PcpPaymentMethodInterface, string>
 */
final class PcpPaymentMethodRegistry extends Collection
{
    /**
     * @param list<class-string<PcpPaymentMethodInterface>> $paymentMethodClasses
     */
    public function __construct(array $paymentMethodClasses = [])
    {
        foreach ($paymentMethodClasses as $paymentMethodClass) {
            $this->set($paymentMethodClass::getTechnicalName(), new $paymentMethodClass());
        }
    }

    public function getByTechnicalName(string $technicalName): PcpPaymentMethodInterface|null
    {
        return $this->get($technicalName);
    }

    public function getById(string $id): PcpPaymentMethodInterface|null
    {
        /** @var PcpPaymentMethodInterface $paymentMethod */
        foreach ($this->elements as $paymentMethod) {
            if ($paymentMethod::getId() === $id) {
                return $paymentMethod;
            }
        }

        return null;
    }
}
