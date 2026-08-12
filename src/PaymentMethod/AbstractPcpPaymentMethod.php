<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\PaymentMethod;

use Shopware\Core\Checkout\Payment\Cart\PaymentHandler\AbstractPaymentHandler;

abstract class AbstractPcpPaymentMethod implements PcpPaymentMethodInterface
{
    /**
     * @param class-string<AbstractPaymentHandler>                    $paymentHandlerClassName
     * @param array<string, array{name: string, description: string}> $translations
     * @param array<string, mixed>|null                                $defaultExtraConfig
     */
    public function __construct(
        private readonly string $paymentHandlerClassName,
        private readonly array $translations,
        private readonly int $position,
        private readonly array|null $defaultExtraConfig = null,
    ) {
    }

    #[\Override]
    final public function getPaymentHandlerClassName(): string
    {
        return $this->paymentHandlerClassName;
    }

    #[\Override]
    final public function getTranslations(): array
    {
        return $this->translations;
    }

    #[\Override]
    final public function getPosition(): int
    {
        return $this->position;
    }

    #[\Override]
    final public function getDefaultExtraConfig(): array|null
    {
        return $this->defaultExtraConfig;
    }
}
