<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Unit;

use NetInventors\PayoneCommercePlatform\Integration\Serialization\JsonSerializer;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Normalizer\ArrayDenormalizer;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use Symfony\Component\Serializer\Serializer;

final class JsonSerializerFactory
{
    public static function create(): JsonSerializer
    {
        $serializer = new Serializer(
            [
                new ArrayDenormalizer(),
                new ObjectNormalizer(propertyTypeExtractor: new ReflectionExtractor()),
            ],
            [new JsonEncoder()],
        );

        return new JsonSerializer($serializer, $serializer);
    }
}
