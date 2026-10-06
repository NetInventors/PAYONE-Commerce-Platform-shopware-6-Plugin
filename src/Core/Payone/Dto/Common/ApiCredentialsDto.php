<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common;

use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\Environment;

final readonly class ApiCredentialsDto
{
    public function __construct(
        public string $apiKey,
        public string $apiSecret,
        public Environment $environment,
    ) {
    }
}
