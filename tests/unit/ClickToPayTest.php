<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Tests\Unit;

use PayoneCommercePlatform\Shopware6\Provider\Card\ClickToPay;
use PayoneCommercePlatform\Shopware6\Provider\Card\Serializer\CardExtraConfigDenormalizer;
use PayoneCommercePlatform\Shopware6\Provider\Card\Struct\CardExtraConfig;
use PHPUnit\Framework\TestCase;

class ClickToPayTest extends TestCase
{
    private const VISA = [
        'visaSrcInitiatorId' => 'initiator',
        'visaSrcDpaId'       => 'dpa',
        'visaEncryptionKey'  => 'key',
        'visaNModulus'       => 'modulus',
    ];

    private const MASTERCARD = [
        'mastercardSrcInitiatorId' => 'initiator',
        'mastercardSrcDpaId'       => 'dpa',
    ];

    public function testClickToPayIsOfferedOnceOneSchemeIsComplete(): void
    {
        self::assertTrue(ClickToPay::configured(self::config(['merchantPresentationName' => 'Shop'] + self::VISA)));
        self::assertTrue(ClickToPay::configured(self::config(['merchantPresentationName' => 'Shop'] + self::MASTERCARD)));
    }

    public function testClickToPayStaysOffWithoutCompleteSchemeData(): void
    {
        // A fresh card profile has every Click to Pay field empty.
        self::assertFalse(ClickToPay::configured(self::config(['merchantPresentationName' => '', 'visaSrcInitiatorId' => ''])));
        self::assertFalse(ClickToPay::configured(self::config(self::VISA)));
        self::assertFalse(ClickToPay::configured(self::config(['merchantPresentationName' => 'Shop', 'visaNModulus' => ' '] + self::VISA)));
        self::assertFalse(ClickToPay::configured(self::config(['merchantPresentationName' => 'Shop', 'mastercardSrcDpaId' => null] + self::MASTERCARD)));
    }

    public function testTheRemovedSwitchNoLongerMatters(): void
    {
        // Profiles saved before the switch was removed may still contain enableCTP.
        self::assertTrue(ClickToPay::configured(self::config(['enableCTP' => false, 'merchantPresentationName' => 'Shop'] + self::MASTERCARD)));
        self::assertFalse(ClickToPay::configured(self::config(['enableCTP' => true, 'merchantPresentationName' => 'Shop'])));
    }

    /** @param array<string, mixed> $extra */
    private static function config(array $extra): CardExtraConfig
    {
        return (new CardExtraConfigDenormalizer())->denormalize($extra, CardExtraConfig::class);
    }
}
