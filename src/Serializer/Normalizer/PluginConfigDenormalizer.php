<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Serializer\Normalizer;

use Monolog\Level;
use NetInventors\PayoneCommercePlatform\Struct\PluginConfigStruct;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class PluginConfigDenormalizer implements DenormalizerInterface
{
    #[\Override]
    public function denormalize(
        $data,
        string $type,
        string|null $format = null,
        array $context = [],
    ): PluginConfigStruct {
        if (!\is_array($data)) {
            throw new NotNormalizableValueException(\sprintf(
                'Expected an array to denormalize "%s", got "%s".',
                PluginConfigStruct::class,
                \get_debug_type($data),
            ));
        }

        return new PluginConfigStruct(
            active: \array_key_exists('active', $data) && $data['active'],
            minimumLogLevel: \array_key_exists('minimumLogLevel', $data)
                ? (int) $data['minimumLogLevel']
                : Level::Debug->value,
            keepLogsDays: isset($data['keepLogsDays']) && \is_numeric($data['keepLogsDays'])
                ? (int) $data['keepLogsDays']
                : null,
        );
    }

    #[\Override]
    public function supportsDenormalization($data, string $type, string|null $format = null, array $context = []): bool
    {
        return PluginConfigStruct::class === $type;
    }

    #[\Override]
    public function getSupportedTypes(string|null $format): array
    {
        return [ PluginConfigStruct::class => false ];
    }
}
