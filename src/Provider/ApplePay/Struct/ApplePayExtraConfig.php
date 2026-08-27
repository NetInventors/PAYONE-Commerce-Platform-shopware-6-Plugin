<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\ApplePay\Struct;

use NetInventors\PayoneCommercePlatform\Struct\PcpExtraConfigInterface;

final readonly class ApplePayExtraConfig implements PcpExtraConfigInterface
{
    /**
     * @param list<string> $supportedNetworks
     */
    public function __construct(
        private string $merchantIdentifier,
        private string $displayName,
        private string $integrationType,
        private string $domainName,
        private array $supportedNetworks,
    ) {
    }

    /**
     * @psalm-mutation-free
     */
    public function getMerchantIdentifier(): string
    {
        return $this->merchantIdentifier;
    }

    /**
     * @psalm-mutation-free
     */
    public function getDisplayName(): string
    {
        return $this->displayName;
    }

    /**
     * @psalm-mutation-free
     */
    public function getIntegrationType(): string
    {
        return $this->integrationType;
    }

    /**
     * @psalm-mutation-free
     */
    public function getDomainName(): string
    {
        return $this->domainName;
    }

    /**
     * @return list<string>
     *
     * @psalm-mutation-free
     */
    public function getSupportedNetworks(): array
    {
        return $this->supportedNetworks;
    }
}
