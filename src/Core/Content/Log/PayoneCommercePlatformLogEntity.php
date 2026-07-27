<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Content\Log;

use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Checkout\Payment\PaymentMethodEntity;
use Shopware\Core\Framework\DataAbstractionLayer\Entity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityIdTrait;

final class PayoneCommercePlatformLogEntity extends Entity
{
    use EntityIdTrait;

    final public const CHANNEL_PAYONE_COMMERCE_PLATFORM = 'payone_commerce_platform';

    protected string $message = '';

    protected int $level = 0;

    protected string $channel = self::CHANNEL_PAYONE_COMMERCE_PLATFORM;

    protected ?array $context = null;

    protected ?array $extra = null;

    protected ?string $paymentMethodId = null;

    protected ?PaymentMethodEntity $paymentMethod = null;

    protected ?string $orderId = null;

    protected ?OrderEntity $order = null;

    protected string $processId = '';

    /**
     * @psalm-mutation-free
     */
    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): void
    {
        $this->message = $message;
    }

    /**
     * @psalm-mutation-free
     */
    public function getLevel(): int
    {
        return $this->level;
    }

    public function setLevel(int $level): void
    {
        $this->level = $level;
    }

    /**
     * @psalm-mutation-free
     */
    public function getChannel(): string
    {
        return $this->channel;
    }

    public function setChannel(string $channel): void
    {
        $this->channel = $channel;
    }

    /**
     * @psalm-mutation-free
     */
    public function getContext(): ?array
    {
        return $this->context;
    }

    public function setContext(?array $context): void
    {
        $this->context = $context;
    }

    /**
     * @psalm-mutation-free
     */
    public function getExtra(): ?array
    {
        return $this->extra;
    }

    public function setExtra(?array $extra): void
    {
        $this->extra = $extra;
    }

    /**
     * @psalm-mutation-free
     */
    public function getPaymentMethodId(): ?string
    {
        return $this->paymentMethodId;
    }

    public function setPaymentMethodId(?string $paymentMethodId): void
    {
        $this->paymentMethodId = $paymentMethodId;
    }

    /**
     * @psalm-mutation-free
     */
    public function getPaymentMethod(): ?PaymentMethodEntity
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(?PaymentMethodEntity $paymentMethod): void
    {
        $this->paymentMethod = $paymentMethod;
    }

    /**
     * @psalm-mutation-free
     */
    public function getOrderId(): ?string
    {
        return $this->orderId;
    }

    public function setOrderId(?string $orderId): void
    {
        $this->orderId = $orderId;
    }

    /**
     * @psalm-mutation-free
     */
    public function getOrder(): ?OrderEntity
    {
        return $this->order;
    }

    public function setOrder(?OrderEntity $order): void
    {
        $this->order = $order;
    }

    /**
     * @psalm-mutation-free
     */
    public function getProcessId(): string
    {
        return $this->processId;
    }

    public function setProcessId(string $processId): void
    {
        $this->processId = $processId;
    }
}
