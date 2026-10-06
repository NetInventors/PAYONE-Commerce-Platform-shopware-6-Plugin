<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Adapter\Sdk;

use NetInventors\PayoneCommercePlatform\Core\Payone\Contract\AuthenticationGatewayInterface;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Authentication\AuthenticationTokenResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PayoneErrorMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\SdkResponseMapper;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Authentication\GetAuthenticationTokensRequest;
use PayoneCommercePlatform\Sdk\ApiClient\AuthenticationApiClient;
use PayoneCommercePlatform\Sdk\Errors\ApiErrorResponseException;
use PayoneCommercePlatform\Sdk\Errors\ApiResponseRetrievalException;

final readonly class PayoneAuthenticationGateway implements AuthenticationGatewayInterface
{
    public function __construct(
        private AuthenticationApiClient $client,
        private SdkResponseMapper $responseMapper,
        private PayoneErrorMapper $errorMapper,
    ) {
    }

    #[\Override]
    public function createToken(GetAuthenticationTokensRequest $request): AuthenticationTokenResultDto
    {
        try {
            return $this->responseMapper->mapAuthenticationToken(
                $this->client->getAuthenticationTokens($request->merchantId, $request->requestId),
            );
        } catch (ApiErrorResponseException|ApiResponseRetrievalException $exception) {
            throw $this->errorMapper->map($exception);
        }
    }
}
