<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Serializer\Normalizer;

use NetInventors\PayoneCommercePlatform\Provider\GooglePay\Struct\GooglePayExtraConfig;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class GooglePayExtraConfigDenormalizer implements DenormalizerInterface
{
    #[\Override]
    public function denormalize(
        $data,
        string $type,
        string|null $format = null,
        array $context = [],
    ): GooglePayExtraConfig {
        if (!\is_array($data)) {
            throw new NotNormalizableValueException(\sprintf(
                'Expected an array to denormalize "%s", got "%s".',
                GooglePayExtraConfig::class,
                \get_debug_type($data),
            ));
        }

        return new GooglePayExtraConfig(
            merchantId: (string) ($data['merchantId'] ?? ''),
            merchantName: (string) ($data['merchantName'] ?? ''),
            buttonColor: (string) ($data['buttonColor'] ?? 'default'),
            buttonType: (string) ($data['buttonType'] ?? 'pay'),
        );
    }

    #[\Override]
    public function supportsDenormalization($data, string $type, string|null $format = null, array $context = []): bool
    {
        return GooglePayExtraConfig::class === $type;
    }

    #[\Override]
    public function getSupportedTypes(string|null $format): array
    {
        return [ GooglePayExtraConfig::class => false ];
    }
}
