<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Integration\Aftersales;

final readonly class PreparedAftersalesOperation
{
    /**
     * @param array<string, mixed> $plan
     * @param \Closure(): object $call
     */
    public function __construct(
        public object $request,
        public \Closure $call,
        public array $plan,
        public bool $switchToExecution = false,
    ) {
    }
}
