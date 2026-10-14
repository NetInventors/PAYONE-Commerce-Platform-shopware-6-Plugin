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
        public string $merchantIdentifier,
        public string $displayName,
        public string $integrationType,
        public string $domainName,
        public array $supportedNetworks,
        public string $merchantCertificatePath,
        public string $merchantPrivateKeyPath,
        public string $merchantPrivateKeyPassphrase,
        public string $domainAssociation = '',
    ) {
    }
}
