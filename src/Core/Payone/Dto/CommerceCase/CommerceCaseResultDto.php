<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\CommerceCase;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\CheckoutResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\CustomerDto;

final readonly class CommerceCaseResultDto
{
    /** @param list<CheckoutResultDto> $checkouts */
    public function __construct(
        public string|null $commerceCaseId,
        public string|null $merchantReference,
        public CustomerDto|null $customer,
        public array $checkouts,
        public \DateTimeImmutable|null $createdAt,
    ) {
    }
}
