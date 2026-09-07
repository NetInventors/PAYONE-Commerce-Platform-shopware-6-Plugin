<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\PaymentMethod;

use NetInventors\PayoneCommercePlatform\Struct\PcpExtraConfigInterface;
use Shopware\Core\Checkout\Payment\Cart\PaymentHandler\AbstractPaymentHandler;

interface PcpPaymentMethodInterface
{
    public static function getId(): string;

    public static function getTechnicalName(): string;

    /**
     * @return class-string<AbstractPaymentHandler>
     */
    public function getPaymentHandlerClassName(): string;

    /**
     * @return array<string, array{name: string, description: string}>
     */
    public function getTranslations(): array;

    public function getPosition(): int;

    /**
     * Default `extraConfig` payload for this payment method's initial payment profile.
     * Null when the payment method has no method-specific settings.
     *
     * @return array<string, mixed>|null
     */
    public function getDefaultExtraConfig(): array|null;

    /**
     * The typed DTO class that PaymentProfileResolver hydrates a profile's raw `extraConfig`
     * array into. Null when the payment method has no method-specific settings.
     *
     * @return class-string<PcpExtraConfigInterface>|null
     */
    public function getExtraConfigClass(): string|null;
}
