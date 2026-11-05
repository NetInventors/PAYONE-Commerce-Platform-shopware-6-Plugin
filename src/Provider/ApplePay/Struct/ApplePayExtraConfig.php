<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Provider\ApplePay\Struct;

use PayoneCommercePlatform\Shopware6\Struct\PcpExtraConfigInterface;

final readonly class ApplePayExtraConfig implements PcpExtraConfigInterface
{
    /**
     * @param list<string> $supportedNetworks
     */
    public function __construct(
        public string $merchantIdentifier,
        public string $displayName,
        public string $integrationType,
        public string $domainName,
        public array $supportedNetworks,
        public string $domainAssociation = '',
    ) {
    }
}
