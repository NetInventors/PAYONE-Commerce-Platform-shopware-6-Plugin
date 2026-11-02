<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Integration\Payment\Method;

use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use PayoneCommercePlatform\Shopware6\Integration\Payment\PaymentMethodContext;

interface PaymentMethodHandlerInterface
{
    public function supports(string $technicalName): bool;

    /**
     * @param array<string, string> $input
     * @param array<array-key, mixed> $extra
     */
    public function validate(array $input, array $extra): void;

    public function build(PaymentMethodContext $context): PaymentMethodDto;
}
