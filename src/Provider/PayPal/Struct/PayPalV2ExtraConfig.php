<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\PayPal\Struct;

use NetInventors\PayoneCommercePlatform\Struct\PcpExtraConfigInterface;

final readonly class PayPalV2ExtraConfig implements PcpExtraConfigInterface
{
    public function __construct(
        public bool $addressSelectionAtPayPal,
        public bool $javaScriptSdkFlow,
    ) {
    }
}
