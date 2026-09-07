<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Serializer\Normalizer;

use NetInventors\PayoneCommercePlatform\Provider\Wero\Struct\WeroExtraConfig;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class WeroExtraConfigDenormalizer implements DenormalizerInterface
{
    #[\Override]
    public function denormalize(
        $data,
        string $type,
        string|null $format = null,
        array $context = [],
    ): WeroExtraConfig {
        if (!\is_array($data)) {
            throw new NotNormalizableValueException(\sprintf(
                'Expected an array to denormalize "%s", got "%s".',
                WeroExtraConfig::class,
                \get_debug_type($data),
            ));
        }

        return new WeroExtraConfig(
            captureTrigger: (string) ($data['captureTrigger'] ?? 'shipping'),
        );
    }

    #[\Override]
    public function supportsDenormalization($data, string $type, string|null $format = null, array $context = []): bool
    {
        return WeroExtraConfig::class === $type;
    }

    #[\Override]
    public function getSupportedTypes(string|null $format): array
    {
        return [ WeroExtraConfig::class => false ];
    }
}
