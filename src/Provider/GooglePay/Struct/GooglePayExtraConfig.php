<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\GooglePay\Struct;

use NetInventors\PayoneCommercePlatform\Struct\PcpExtraConfigInterface;

final readonly class GooglePayExtraConfig implements PcpExtraConfigInterface
{
    public function __construct(
        public string $merchantId,
        public string $merchantName,
        public string $buttonColor,
        public string $buttonType,
    ) {
    }
}
