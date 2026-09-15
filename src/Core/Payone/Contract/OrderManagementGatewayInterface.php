<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Contract;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\OrderManagement\CancellationResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\OrderManagement\DeliveryResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\OrderManagement\OrderResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\OrderManagement\RefundResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\OrderManagement\CancelOrderRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\OrderManagement\CreateOrderRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\OrderManagement\DeliverOrderRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\OrderManagement\ReturnOrderRequest;

interface OrderManagementGatewayInterface
{
    public function createOrder(CreateOrderRequest $request): OrderResultDto;

    public function deliver(DeliverOrderRequest $request): DeliveryResultDto;

    public function cancel(CancelOrderRequest $request): CancellationResultDto;

    public function return(ReturnOrderRequest $request): RefundResultDto;
}
