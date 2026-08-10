<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Struct;

interface PluginConfigStructInterface
{
    public function isActive(): bool;

    public function getMinimumLogLevel(): int;

    public function getKeepLogsDays(): ?int;
}
