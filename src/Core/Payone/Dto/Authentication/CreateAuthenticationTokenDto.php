<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Authentication;

final readonly class CreateAuthenticationTokenDto
{
    public function __construct(
        public string $merchantId,
        public string|null $requestId = null,
    ) {
    }
}
