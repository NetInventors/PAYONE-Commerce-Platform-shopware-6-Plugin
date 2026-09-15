<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Adapter\Sdk;

use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\CheckoutGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\CheckoutCollectionDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Checkout\CheckoutResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Common\PaymentResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CheckoutSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PayoneErrorMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\SdkQueryMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\SdkResponseMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout\CompleteCheckoutRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout\CreateCheckoutRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout\DeleteCheckoutRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout\GetCheckoutRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout\GetCheckoutsRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Checkout\UpdateCheckoutRequest;
use PayoneCommercePlatform\Sdk\ApiClient\CheckoutApiClient;
use PayoneCommercePlatform\Sdk\Errors\ApiErrorResponseException;
use PayoneCommercePlatform\Sdk\Errors\ApiResponseRetrievalException;

final readonly class PayoneCheckoutGateway implements CheckoutGatewayInterface
{
    public function __construct(
        private CheckoutApiClient $client,
        private CheckoutSdkMapper $mapper,
        private SdkQueryMapper $queryMapper,
        private SdkResponseMapper $responseMapper,
        private PayoneErrorMapper $errorMapper,
    ) {
    }

    #[\Override]
    public function create(CreateCheckoutRequest $request): CheckoutResultDto
    {
        try {
            $response = $this->client->createCheckout(
                $request->merchantId,
                $request->commerceCaseId,
                $this->mapper->mapCreateRequest($request),
            );

            return $this->responseMapper->mapCheckout($response, $request->commerceCaseId, $request->checkout->lineItems);
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function get(GetCheckoutRequest $request): CheckoutResultDto
    {
        try {
            return $this->responseMapper->mapCheckout($this->client->getCheckout(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function search(GetCheckoutsRequest $request): CheckoutCollectionDto
    {
        try {
            return $this->responseMapper->mapCheckoutCollection(
                $this->client->getCheckouts($request->merchantId, $this->queryMapper->mapCheckouts($request)),
            );
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function update(UpdateCheckoutRequest $request): void
    {
        try {
            $this->client->updateCheckout(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
                $this->mapper->mapUpdateRequest($request),
            );
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function delete(DeleteCheckoutRequest $request): void
    {
        try {
            $this->client->deleteCheckout($request->merchantId, $request->commerceCaseId, $request->checkoutId);
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function complete(CompleteCheckoutRequest $request): PaymentResultDto
    {
        try {
            return $this->responseMapper->mapCompletePayment($this->client->completeCheckout(
                $request->merchantId,
                $request->commerceCaseId,
                $request->checkoutId,
                $this->mapper->mapCompleteRequest($request),
            ));
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }
}
