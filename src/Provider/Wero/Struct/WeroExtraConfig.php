<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Wero\Struct;

use NetInventors\PayoneCommercePlatform\Struct\PcpExtraConfigInterface;

final readonly class WeroExtraConfig implements PcpExtraConfigInterface
{
    public function __construct(
        private string $captureTrigger,
    ) {
    }

    /**
     * @psalm-mutation-free
     */
    public function getCaptureTrigger(): string
    {
        return $this->captureTrigger;
    }
}
