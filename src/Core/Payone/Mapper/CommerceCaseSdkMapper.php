<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Core\Payone\Mapper;

use NetInventors\PayoneCommercePlatform\Core\Payone\Request\CommerceCase\CreateCommerceCaseRequest;
use NetInventors\PayoneCommercePlatform\Core\Payone\Request\CommerceCase\UpdateCommerceCaseRequest;
use PayoneCommercePlatform\Sdk\Models\CreateCommerceCaseRequest as SdkCreateCommerceCaseRequest;
use PayoneCommercePlatform\Sdk\Models\PatchCommerceCaseRequest;

final readonly class CommerceCaseSdkMapper
{
    public function __construct(
        private CommonSdkMapper $commonMapper,
        private CheckoutSdkMapper $checkoutMapper,
    ) {
    }

    public function mapCreateRequest(CreateCommerceCaseRequest $request): SdkCreateCommerceCaseRequest
    {
        return new SdkCreateCommerceCaseRequest(
            merchantReference: $request->merchantReference,
            customer: $this->commonMapper->mapCustomer($request->customer),
            creationDateTime: null === $request->createdAt ? null : \DateTime::createFromImmutable($request->createdAt),
            checkout: null === $request->checkout ? null : $this->checkoutMapper->mapInput($request->checkout),
        );
    }

    public function mapUpdateCustomerRequest(UpdateCommerceCaseRequest $request): PatchCommerceCaseRequest
    {
        return new PatchCommerceCaseRequest($this->commonMapper->mapCustomer($request->customer));
    }
}
