<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Contract;

use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\CommerceCase\CommerceCaseCollectionDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Dto\CommerceCase\CommerceCaseResultDto;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\CommerceCase\CreateCommerceCaseRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\CommerceCase\GetCommerceCaseRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\CommerceCase\GetCommerceCasesRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\CommerceCase\UpdateCommerceCaseRequest;

interface CommerceCaseGatewayInterface
{
    public function create(CreateCommerceCaseRequest $request): CommerceCaseResultDto;

    public function get(GetCommerceCaseRequest $request): CommerceCaseResultDto;

    public function search(GetCommerceCasesRequest $request): CommerceCaseCollectionDto;

    public function updateCustomer(UpdateCommerceCaseRequest $request): void;
}
