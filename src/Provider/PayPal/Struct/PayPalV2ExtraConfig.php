<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\PayPal\Struct;

use NetInventors\PayoneCommercePlatform\Struct\PcpExtraConfigInterface;

final readonly class PayPalV2ExtraConfig implements PcpExtraConfigInterface
{
    public function __construct(
        private bool $addressSelectionAtPayPal,
        private bool $javaScriptSdkFlow,
    ) {
    }

    /**
     * @psalm-mutation-free
     */
    public function isAddressSelectionAtPayPal(): bool
    {
        return $this->addressSelectionAtPayPal;
    }

    /**
     * @psalm-mutation-free
     */
    public function isJavaScriptSdkFlow(): bool
    {
        return $this->javaScriptSdkFlow;
    }
}
