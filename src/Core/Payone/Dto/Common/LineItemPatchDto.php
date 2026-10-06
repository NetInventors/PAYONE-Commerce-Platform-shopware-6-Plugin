<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common;

use NetInventors\PayoneCommercePlatform\Core\Payone\Enum\ProductType;

final readonly class LineItemPatchDto
{
    public function __construct(
        public string $payoneItemId,
        public int $unitPrice,
        public int $quantity,
        public string|null $productNumber = null,
        public string|null $label = null,
        public int|null $taxAmount = null,
        public bool $taxAmountPerUnit = false,
        public ProductType $type = ProductType::Goods,
        public string|null $productUrl = null,
        public string|null $productImageUrl = null,
        public string|null $productCategoryPath = null,
        public string|null $merchantShopDeliveryReference = null,
    ) {
    }
}
