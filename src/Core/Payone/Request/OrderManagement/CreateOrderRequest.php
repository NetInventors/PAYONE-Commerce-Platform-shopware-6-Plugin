<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Request\OrderManagement;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\QuantityItemDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\TransactionReferenceDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentMethod\PaymentMethodDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\OperationType;

final readonly class CreateOrderRequest
{
    /** @param list<QuantityItemDto> $items */
    public function __construct(
        public string $merchantId,
        public string $commerceCaseId,
        public string $checkoutId,
        public OperationType $type,
        public TransactionReferenceDto $reference,
        public PaymentMethodDto $paymentMethod,
        public array $items = [],
    ) {
    }
}
