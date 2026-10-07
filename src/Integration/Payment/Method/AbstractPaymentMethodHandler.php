<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment\Method;

abstract readonly class AbstractPaymentMethodHandler implements PaymentMethodHandlerInterface
{
    /** @param list<string> $technicalNames */
    public function __construct(
        private array $technicalNames,
    ) {
    }

    #[\Override]
    public function supports(string $technicalName): bool
    {
        return in_array($technicalName, $this->technicalNames, true);
    }
}
