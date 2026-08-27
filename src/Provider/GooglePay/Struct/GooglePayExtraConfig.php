<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\GooglePay\Struct;

use NetInventors\PayoneCommercePlatform\Struct\PcpExtraConfigInterface;

final readonly class GooglePayExtraConfig implements PcpExtraConfigInterface
{
    public function __construct(
        private string $merchantId,
        private string $merchantName,
        private string $buttonColor,
        private string $buttonType,
    ) {
    }

    /**
     * @psalm-mutation-free
     */
    public function getMerchantId(): string
    {
        return $this->merchantId;
    }

    /**
     * @psalm-mutation-free
     */
    public function getMerchantName(): string
    {
        return $this->merchantName;
    }

    /**
     * @psalm-mutation-free
     */
    public function getButtonColor(): string
    {
        return $this->buttonColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getButtonType(): string
    {
        return $this->buttonType;
    }
}
