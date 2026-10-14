<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Unit;

use NetInventors\PayoneCommercePlatform\Provider\Card\ClickToPay;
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
        self::assertTrue(ClickToPay::configured(['merchantPresentationName' => 'Shop'] + self::VISA));
        self::assertTrue(ClickToPay::configured(['merchantPresentationName' => 'Shop'] + self::MASTERCARD));
    }

    public function testClickToPayStaysOffWithoutCompleteSchemeData(): void
    {
        // A fresh card profile has every Click to Pay field empty.
        self::assertFalse(ClickToPay::configured(['merchantPresentationName' => '', 'visaSrcInitiatorId' => '']));
        self::assertFalse(ClickToPay::configured(self::VISA));
        self::assertFalse(ClickToPay::configured(['merchantPresentationName' => 'Shop', 'visaNModulus' => ' '] + self::VISA));
        self::assertFalse(ClickToPay::configured(['merchantPresentationName' => 'Shop', 'mastercardSrcDpaId' => null] + self::MASTERCARD));
    }

    public function testTheRemovedSwitchNoLongerMatters(): void
    {
        // Profiles saved before the switch was removed may still contain enableCTP.
        self::assertTrue(ClickToPay::configured(['enableCTP' => false, 'merchantPresentationName' => 'Shop'] + self::MASTERCARD));
        self::assertFalse(ClickToPay::configured(['enableCTP' => true, 'merchantPresentationName' => 'Shop']));
    }
}
