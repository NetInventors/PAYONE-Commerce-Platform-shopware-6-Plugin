<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Struct;

final readonly class PluginConfigStruct implements PluginConfigStructInterface
{
    public function __construct(
        private bool $active = false,
    ) {
    }

    #[\Override]
    public function isActive(): bool
    {
        return $this->active;
    }
}
