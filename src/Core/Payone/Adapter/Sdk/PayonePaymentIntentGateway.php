<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Adapter\Sdk;

use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\PaymentIntentGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\PaymentIntent\PaymentIntentResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentIntentSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PayoneErrorMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\SdkResponseMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentIntent\CreatePaymentIntentRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\PaymentIntent\GetPaymentIntentRequest;
use PayoneCommercePlatform\Sdk\ApiClient\PaymentIntentApiClient;
use PayoneCommercePlatform\Sdk\Errors\ApiErrorResponseException;
use PayoneCommercePlatform\Sdk\Errors\ApiResponseRetrievalException;

final readonly class PayonePaymentIntentGateway implements PaymentIntentGatewayInterface
{
    public function __construct(
        private PaymentIntentApiClient $client,
        private PaymentIntentSdkMapper $mapper,
        private SdkResponseMapper $responseMapper,
        private PayoneErrorMapper $errorMapper,
    ) {
    }

    #[\Override]
    public function create(CreatePaymentIntentRequest $request): PaymentIntentResultDto
    {
        try {
            return $this->responseMapper->mapCreatePaymentIntent($this->client->createPaymentIntent(
                $request->merchantId,
                $this->mapper->mapCreateRequest($request),
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function get(GetPaymentIntentRequest $request): PaymentIntentResultDto
    {
        try {
            return $this->responseMapper->mapPaymentIntent($this->client->getPaymentIntent(
                $request->merchantId,
                $request->paymentIntentId,
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }
}
