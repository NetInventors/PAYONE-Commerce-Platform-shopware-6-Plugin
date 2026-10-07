<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Integration\Payment\Method;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentMethodContext;

interface PaymentMethodHandlerInterface
{
    public function supports(string $technicalName): bool;

    /**
     * @param array<string, string> $input
     * @param array<array-key, mixed> $extra
     */
    public function validate(array $input, array $extra): void;

    public function build(PaymentMethodContext $context): PaymentMethodDto|null;
}
