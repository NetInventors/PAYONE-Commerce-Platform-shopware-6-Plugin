<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Struct;

use Monolog\Level;

final readonly class PluginConfigStruct implements PluginConfigStructInterface
{
    public function __construct(
        private bool $active = false,
        private int $minimumLogLevel = Level::Debug->value,
        private ?int $keepLogsDays = null,
    ) {
    }

    /**
     * @psalm-mutation-free
     */
    #[\Override]
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * @psalm-mutation-free
     */
    #[\Override]
    public function getMinimumLogLevel(): int
    {
        return $this->minimumLogLevel;
    }

    /**
     * @psalm-mutation-free
     */
    #[\Override]
    public function getKeepLogsDays(): ?int
    {
        return $this->keepLogsDays;
    }
}
