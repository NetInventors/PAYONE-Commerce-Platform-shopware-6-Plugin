<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Adapter\Sdk;

use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PaymentExecutionGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\PaymentExecutionResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\PaymentResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentExecution\FundSplitResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentExecution\PausePaymentResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentExecution\PaymentOperationResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentExecutionSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PayoneErrorMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\SdkResponseMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\CancelPaymentExecutionRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\CapturePaymentExecutionRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\CompletePaymentRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\CreateFundSplitRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\CreatePaymentRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\PausePaymentRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\RefreshPaymentRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentExecution\RefundPaymentExecutionRequest;
use PayoneCommercePlatform\Sdk\ApiClient\PaymentExecutionApiClient;
use PayoneCommercePlatform\Sdk\Errors\ApiErrorResponseException;
use PayoneCommercePlatform\Sdk\Errors\ApiResponseRetrievalException;

final readonly class PayonePaymentExecutionGateway implements PaymentExecutionGatewayInterface
{
    public function __construct(
        private PaymentExecutionApiClient $client,
        private PaymentExecutionSdkMapper $mapper,
        private SdkResponseMapper $responseMapper,
        private PayoneErrorMapper $errorMapper,
    ) {
    }

    #[\Override]
    public function create(CreatePaymentRequest $request): PaymentResultDto
    {
        try {
            return $this->responseMapper->mapCreatePayment($this->client->createPayment(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
                $this->mapper->mapCreateRequest($request),
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function cancel(CancelPaymentExecutionRequest $request): PaymentOperationResultDto
    {
        try {
            return $this->responseMapper->mapCancelPayment($this->client->cancelPaymentExecution(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
                $request->paymentExecutionId,
                $this->mapper->mapCancelRequest($request),
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function capture(CapturePaymentExecutionRequest $request): PaymentOperationResultDto
    {
        try {
            return $this->responseMapper->mapCapturePayment($this->client->capturePaymentExecution(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
                $request->paymentExecutionId,
                $this->mapper->mapCaptureRequest($request),
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function complete(CompletePaymentRequest $request): PaymentResultDto
    {
        try {
            return $this->responseMapper->mapCompletePayment($this->client->completePayment(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
                $request->paymentExecutionId,
                $this->mapper->mapCompleteRequest($request),
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function refund(RefundPaymentExecutionRequest $request): PaymentOperationResultDto
    {
        try {
            return $this->responseMapper->mapRefundPayment($this->client->refundPaymentExecution(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
                $request->paymentExecutionId,
                $this->mapper->mapRefundRequest($request),
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function pause(PausePaymentRequest $request): PausePaymentResultDto
    {
        try {
            return $this->responseMapper->mapPausePayment($this->client->pausePayment(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
                $request->paymentExecutionId,
                $this->mapper->mapPauseRequest($request),
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function refresh(RefreshPaymentRequest $request): PaymentExecutionResultDto
    {
        try {
            return $this->responseMapper->mapPaymentExecution($this->client->refreshPayment(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
                $request->paymentExecutionId,
                $this->mapper->mapRefreshRequest($request),
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function createFundSplit(CreateFundSplitRequest $request): FundSplitResultDto
    {
        try {
            return $this->responseMapper->mapFundSplitResponse($this->client->createFundSplit(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
                $request->paymentExecutionId,
                $request->eventId,
                $this->mapper->mapFundSplitRequest($request),
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }
}
