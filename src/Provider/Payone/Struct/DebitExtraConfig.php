<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Payone\Struct;

use NetInventors\PayoneCommercePlatform\Struct\PcpExtraConfigInterface;

final readonly class DebitExtraConfig implements PcpExtraConfigInterface
{
    public function __construct(
        private string $creditorId,
    ) {
    }

    /**
     * @psalm-mutation-free
     */
    public function getCreditorId(): string
    {
        return $this->creditorId;
    }
}
