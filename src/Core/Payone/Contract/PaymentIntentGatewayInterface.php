<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Contract;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentIntent\PaymentIntentResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentIntent\CreatePaymentIntentRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentIntent\GetPaymentIntentRequest;

interface PaymentIntentGatewayInterface
{
    public function create(CreatePaymentIntentRequest $request): PaymentIntentResultDto;

    public function get(GetPaymentIntentRequest $request): PaymentIntentResultDto;
}
