<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Contract;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\CheckoutCollectionDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\CheckoutResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\PaymentResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout\CompleteCheckoutRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout\CreateCheckoutRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout\DeleteCheckoutRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout\GetCheckoutRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout\GetCheckoutsRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout\UpdateCheckoutRequest;

interface CheckoutGatewayInterface
{
    public function create(CreateCheckoutRequest $request): CheckoutResultDto;

    public function get(GetCheckoutRequest $request): CheckoutResultDto;

    public function search(GetCheckoutsRequest $request): CheckoutCollectionDto;

    public function update(UpdateCheckoutRequest $request): void;

    public function delete(DeleteCheckoutRequest $request): void;

    public function complete(CompleteCheckoutRequest $request): PaymentResultDto;
}
