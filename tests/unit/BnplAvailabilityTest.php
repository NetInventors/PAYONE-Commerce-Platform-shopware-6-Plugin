<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Tests\Unit;

use PayoneCommercePlatform\Shopware6\Core\Payone\Dto\Common\CustomerDto;
use PayoneCommercePlatform\Shopware6\Core\Payone\Enum\BusinessRelation;
use PayoneCommercePlatform\Shopware6\Core\Payone\Mapper\CommonSdkMapper;
use PayoneCommercePlatform\Shopware6\Provider\Payone\BnplAvailability;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;
use Shopware\Core\System\Country\CountryEntity;

class BnplAvailabilityTest extends TestCase
{
    public function testBnplIsOnlyOfferedInGermanyAndAustriaInEuro(): void
    {
        $availability = new BnplAvailability();

        self::assertTrue($availability->allows(self::address('DE'), null, 'EUR', true));
        self::assertTrue($availability->allows(self::address('at'), null, 'EUR', true));
        self::assertFalse($availability->allows(self::address('ES'), null, 'EUR', true));
        self::assertFalse($availability->allows(self::address('DE'), null, 'CHF', true));
    }

    public function testDeliveryToAnotherAddressIsNotAllowed(): void
    {
        $availability = new BnplAvailability();
        $billing      = self::address('DE');

        self::assertTrue($availability->allows($billing, $billing, 'EUR', true));
        // A second address record with the same content is still the billing address.
        self::assertTrue($availability->allows($billing, self::address('DE', street: ' musterstraße 1 '), 'EUR', true));
        self::assertFalse($availability->allows($billing, self::address('DE', street: 'Andere Straße 2'), 'EUR', true));
    }

    public function testOnlyTheSecuredInvoiceAcceptsBusinessCustomers(): void
    {
        $availability = new BnplAvailability();
        $company      = self::address('DE', company: 'Muster GmbH');

        self::assertTrue($availability->allows($company, null, 'EUR', true));
        self::assertFalse($availability->allows($company, null, 'EUR', false));
        self::assertTrue($availability->allows(self::address('DE', company: ' '), null, 'EUR', false));
    }

    public function testBnplStaysListedWhileTheAddressIsStillUnknown(): void
    {
        self::assertTrue((new BnplAvailability())->allows(null, null, 'EUR', false));
    }

    public function testBusinessRelationIsSentToPayone(): void
    {
        $customer = (new CommonSdkMapper())->mapCustomer(
            new CustomerDto(companyName: 'Muster GmbH', businessRelation: BusinessRelation::B2B),
        );

        self::assertSame('B2B', $customer?->getBusinessRelation()?->value);
    }

    private static function address(string $country, string $street = 'Musterstraße 1', string $company = ''): CustomerAddressEntity
    {
        $address = new CustomerAddressEntity();
        $address->setId(md5($country . $street . $company));
        $address->setCompany($company);
        $address->setFirstName('Max');
        $address->setLastName('Mustermann');
        $address->setStreet($street);
        $address->setZipcode('10115');
        $address->setCity('Berlin');
        $address->setCountryId('country-' . strtolower($country));
        $countryEntity = new CountryEntity();
        $countryEntity->setIso($country);
        $address->setCountry($countryEntity);

        return $address;
    }
}
