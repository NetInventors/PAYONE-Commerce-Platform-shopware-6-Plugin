<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Adapter\Sdk;

use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PaymentInformationGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentInformation\PaymentInformationRefundResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentInformation\PaymentInformationResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentInformationSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PayoneErrorMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\SdkResponseMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentInformation\CreatePaymentInformationRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentInformation\GetPaymentInformationRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentInformation\RefundPaymentInformationRequest;
use PayoneCommercePlatform\Sdk\ApiClient\PaymentInformationApiClient;
use PayoneCommercePlatform\Sdk\Errors\ApiErrorResponseException;
use PayoneCommercePlatform\Sdk\Errors\ApiResponseRetrievalException;

final readonly class PayonePaymentInformationGateway implements PaymentInformationGatewayInterface
{
    public function __construct(
        private PaymentInformationApiClient $client,
        private PaymentInformationSdkMapper $mapper,
        private SdkResponseMapper $responseMapper,
        private PayoneErrorMapper $errorMapper,
    ) {
    }

    #[\Override]
    public function create(CreatePaymentInformationRequest $request): PaymentInformationResultDto
    {
        try {
            return $this->responseMapper->mapPaymentInformation($this->client->createPaymentInformation(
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
    public function get(GetPaymentInformationRequest $request): PaymentInformationResultDto
    {
        try {
            return $this->responseMapper->mapPaymentInformation($this->client->getPaymentInformation(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
                $request->paymentInformationId,
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function refund(RefundPaymentInformationRequest $request): PaymentInformationRefundResultDto
    {
        try {
            return $this->responseMapper->mapPaymentInformationRefund($this->client->refundPaymentInformation(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
                $request->paymentInformationId,
                $this->mapper->mapRefundRequest($request),
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }
}
