<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Authentication;

final readonly class AuthenticationTokenResultDto
{
    public function __construct(
        public string|null $token,
        public string|null $id,
        public \DateTimeImmutable|null $createdAt,
        public \DateTimeImmutable|null $expiresAt,
    ) {
    }
}
