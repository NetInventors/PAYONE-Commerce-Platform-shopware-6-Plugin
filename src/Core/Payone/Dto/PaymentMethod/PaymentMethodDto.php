<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod;

interface PaymentMethodDto
{
    public function paymentProductId(): int;
}
