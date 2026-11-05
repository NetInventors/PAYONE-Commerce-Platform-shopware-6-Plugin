<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Integration\Payment;

final readonly class AppleWalletHeader
{
    public function __construct(
        public string $ephemeralPublicKey,
        public string $publicKeyHash,
        public string $transactionId,
        public string|null $applicationData = null,
    ) {
    }
}
