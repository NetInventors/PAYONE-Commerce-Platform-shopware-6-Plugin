<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Payone\Struct;

use NetInventors\PayoneCommercePlatform\Struct\PcpExtraConfigInterface;

final readonly class DebitExtraConfig implements PcpExtraConfigInterface
{
    public function __construct(
        public string $creditorId,
    ) {
    }
}
