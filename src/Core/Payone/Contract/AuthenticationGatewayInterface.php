<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Contract;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\Authentication\AuthenticationTokenResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\Authentication\GetAuthenticationTokensRequest;

interface AuthenticationGatewayInterface
{
    public function createToken(GetAuthenticationTokensRequest $request): AuthenticationTokenResultDto;
}
