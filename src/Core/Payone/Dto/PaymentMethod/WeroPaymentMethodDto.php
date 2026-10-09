<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\CustomerDeviceDto;

/**
 * PAYONE only supports Wero as direct sale; pre-authorisation and the capture trigger are not available yet.
 */
final readonly class WeroPaymentMethodDto implements PaymentMethodDto
{
    public function __construct(
        private int $paymentProductId,
        public string $returnUrl,
        public CustomerDeviceDto|null $customerDevice = null,
    ) {
    }

    #[\Override]
    public function paymentProductId(): int
    {
        return $this->paymentProductId;
    }
}
