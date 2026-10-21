<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Serializer\Normalizer;

use NetInventors\PayoneCommercePlatform\Provider\ApplePay\Struct\ApplePayExtraConfig;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class ApplePayExtraConfigDenormalizer implements DenormalizerInterface
{
    #[\Override]
    public function denormalize(
        $data,
        string $type,
        string|null $format = null,
        array $context = [],
    ): ApplePayExtraConfig {
        if (!\is_array($data)) {
            throw new NotNormalizableValueException(\sprintf(
                'Expected an array to denormalize "%s", got "%s".',
                ApplePayExtraConfig::class,
                \get_debug_type($data),
            ));
        }

        /** @var list<string> $supportedNetworks */
        $supportedNetworks = \is_array($data['supportedNetworks'] ?? null) ? $data['supportedNetworks'] : [];

        return new ApplePayExtraConfig(
            merchantIdentifier: (string) ($data['merchantIdentifier'] ?? ''),
            displayName: (string) ($data['displayName'] ?? ''),
            integrationType: (string) ($data['integrationType'] ?? 'MERCHANT_CERTIFICATE'),
            domainName: (string) ($data['domainName'] ?? ''),
            supportedNetworks: $supportedNetworks,
            merchantCertificatePath: (string) ($data['merchantCertificatePath'] ?? ''),
            merchantPrivateKeyPath: (string) ($data['merchantPrivateKeyPath'] ?? ''),
            merchantPrivateKeyPassphrase: (string) ($data['merchantPrivateKeyPassphrase'] ?? ''),
            domainAssociation: (string) ($data['domainAssociation'] ?? ''),
        );
    }

    #[\Override]
    public function supportsDenormalization($data, string $type, string|null $format = null, array $context = []): bool
    {
        return ApplePayExtraConfig::class === $type;
    }

    #[\Override]
    public function getSupportedTypes(string|null $format): array
    {
        return [ ApplePayExtraConfig::class => false ];
    }
}
