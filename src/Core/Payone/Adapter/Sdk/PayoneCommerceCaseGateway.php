<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Adapter\Sdk;

use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\CommerceCaseGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\CommerceCase\CommerceCaseCollectionDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\CommerceCase\CommerceCaseResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CommerceCaseSdkMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PayoneErrorMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\SdkQueryMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\SdkResponseMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\CommerceCase\CreateCommerceCaseRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\CommerceCase\GetCommerceCaseRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\CommerceCase\GetCommerceCasesRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\CommerceCase\UpdateCommerceCaseRequest;
use PayoneCommercePlatform\Sdk\ApiClient\CommerceCaseApiClient;
use PayoneCommercePlatform\Sdk\Errors\ApiErrorResponseException;
use PayoneCommercePlatform\Sdk\Errors\ApiResponseRetrievalException;

final readonly class PayoneCommerceCaseGateway implements CommerceCaseGatewayInterface
{
    public function __construct(
        private CommerceCaseApiClient $client,
        private CommerceCaseSdkMapper $mapper,
        private SdkQueryMapper $queryMapper,
        private SdkResponseMapper $responseMapper,
        private PayoneErrorMapper $errorMapper,
    ) {
    }

    #[\Override]
    public function create(CreateCommerceCaseRequest $request): CommerceCaseResultDto
    {
        try {
            $response = $this->client->createCommerceCase(
                $request->merchantId,
                $this->mapper->mapCreateRequest($request),
            );

            return $this->responseMapper->mapCommerceCase($response, $request->checkout?->lineItems ?? []);
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function get(GetCommerceCaseRequest $request): CommerceCaseResultDto
    {
        try {
            return $this->responseMapper->mapCommerceCase(
                $this->client->getCommerceCase($request->merchantId, $request->commerceCaseId),
            );
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function search(GetCommerceCasesRequest $request): CommerceCaseCollectionDto
    {
        try {
            return $this->responseMapper->mapCommerceCaseCollection(
                array_values(
                    $this->client->getCommerceCases(
                        $request->merchantId,
                        $this->queryMapper->mapCommerceCases($request),
                    ),
                ),
            );
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }

    #[\Override]
    public function updateCustomer(UpdateCommerceCaseRequest $request): void
    {
        try {
            $this->client->updateCommerceCase(
                $request->merchantId,
                $request->commerceCaseId,
                $this->mapper->mapUpdateCustomerRequest($request),
            );
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }
}
