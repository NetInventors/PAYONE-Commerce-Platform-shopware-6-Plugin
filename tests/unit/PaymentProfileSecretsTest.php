<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Tests\Unit;

use PayoneCommercePlatform\Shopware6\Core\Content\PaymentProfile\PaymentProfileDefinition;
use PayoneCommercePlatform\Shopware6\Core\Content\PaymentProfile\PaymentProfileEntity;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Field;
use Shopware\Core\Framework\DataAbstractionLayer\Field\Flag\ApiAware;
use Shopware\Core\Framework\DataAbstractionLayer\FieldCollection;

class PaymentProfileSecretsTest extends TestCase
{
    public function testSecretsAreWriteOnlyForTheAdminApi(): void
    {
        $fields = [];

        /** @var FieldCollection $collection */
        $collection = (new \ReflectionMethod(PaymentProfileDefinition::class, 'defineFields'))
            ->invoke(new PaymentProfileDefinition());

        foreach ($collection as $field) {
            \assert($field instanceof Field);
            $fields[$field->getPropertyName()] = $field->is(ApiAware::class);
        }

        // Shopware's API encoders drop fields without ApiAware from every response; writes still work.
        self::assertFalse($fields['apiSecret']);
        self::assertFalse($fields['testApiSecret']);
        self::assertTrue($fields['apiKey']);
        self::assertTrue($fields['apiSecretStored']);
        self::assertTrue($fields['testApiSecretStored']);
    }

    public function testTheAdminOnlyLearnsWhetherAProfileHasItsOwnSecret(): void
    {
        $profile = new PaymentProfileEntity();
        $profile->setApiSecret('own-secret');

        $json = $profile->jsonSerialize();

        self::assertTrue($json['apiSecretStored']);
        self::assertFalse($json['testApiSecretStored']);
        self::assertArrayNotHasKey('apiSecret', $json);
        self::assertArrayNotHasKey('testApiSecret', $json);
    }
}
