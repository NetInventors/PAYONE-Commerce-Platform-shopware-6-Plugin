<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Contract;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\PaymentExecutionResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\PaymentResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentExecution\FundSplitResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentExecution\PausePaymentResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentExecution\PaymentOperationResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\CancelPaymentExecutionRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\CapturePaymentExecutionRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\CompletePaymentRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\CreateFundSplitRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\CreatePaymentRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\PausePaymentRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\RefreshPaymentRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\RefundPaymentExecutionRequest;

interface PaymentExecutionGatewayInterface
{
    public function create(CreatePaymentRequest $request): PaymentResultDto;

    public function cancel(CancelPaymentExecutionRequest $request): PaymentOperationResultDto;

    public function capture(CapturePaymentExecutionRequest $request): PaymentOperationResultDto;

    public function complete(CompletePaymentRequest $request): PaymentResultDto;

    public function refund(RefundPaymentExecutionRequest $request): PaymentOperationResultDto;

    public function pause(PausePaymentRequest $request): PausePaymentResultDto;

    public function refresh(RefreshPaymentRequest $request): PaymentExecutionResultDto;

    public function createFundSplit(CreateFundSplitRequest $request): FundSplitResultDto;
}
