<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Contract;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentInformation\PaymentInformationRefundResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentInformation\PaymentInformationResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentInformation\CreatePaymentInformationRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentInformation\GetPaymentInformationRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentInformation\RefundPaymentInformationRequest;

interface PaymentInformationGatewayInterface
{
    public function create(CreatePaymentInformationRequest $request): PaymentInformationResultDto;

    public function get(GetPaymentInformationRequest $request): PaymentInformationResultDto;

    public function refund(RefundPaymentInformationRequest $request): PaymentInformationRefundResultDto;
}
