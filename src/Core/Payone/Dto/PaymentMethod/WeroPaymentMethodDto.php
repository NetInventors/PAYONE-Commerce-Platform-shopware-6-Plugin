<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\CustomerDeviceDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\AuthorizationMode;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\CaptureTrigger;

final readonly class WeroPaymentMethodDto implements PaymentMethodDto
{
    public function __construct(
        private int $paymentProductId,
        public AuthorizationMode $authorizationMode,
        public string $returnUrl,
        public CaptureTrigger $captureTrigger,
        public CustomerDeviceDto|null $customerDevice = null,
    ) {
    }

    #[\Override]
    public function paymentProductId(): int
    {
        return $this->paymentProductId;
    }
}
