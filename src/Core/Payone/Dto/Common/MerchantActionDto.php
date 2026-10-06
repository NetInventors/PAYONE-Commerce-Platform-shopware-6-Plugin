<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common;

final readonly class MerchantActionDto
{
    public function __construct(
        public string|null $type,
        public string|null $redirectUrl,
    ) {
    }
}
