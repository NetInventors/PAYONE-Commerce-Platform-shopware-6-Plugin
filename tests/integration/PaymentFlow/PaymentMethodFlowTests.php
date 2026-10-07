<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Integration;

use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Payment\PaymentMethodEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\SalesChannelContext;

trait PaymentMethodFlowTests
{
    public function testValidateDoesNotReturnPersistablePaymentCredentials(): void
    {
        $context = $this->createMock(SalesChannelContext::class);
        $method  = new PaymentMethodEntity();
        $method->setId(self::METHOD);
        $context->method('getPaymentMethod')->willReturn($method);
        $context->method('getSalesChannelId')->willReturn(self::CHANNEL);
        $context->method('getContext')->willReturn(Context::createDefaultContext());
        $this->profile->setTechnicalName('pcp_card');
        $handler = new \NetInventors\PayoneCommercePlatform\Provider\Card\PaymentHandler\CardPaymentHandler(
            $this->payments,
            $this->settings,
            \NetInventors\PayoneCommercePlatform\Tests\Unit\PaymentMethodBuilderFactory::create(),
            $this->guard,
            $this->requests,
        );
        self::assertNull(
            $handler->validate(
                new Cart('test-cart'),
                new RequestDataBag(
                    [
                        'pcpPayment' => [
                            'csrf' => $this->guard->token(
                                $this->request,
                                self::CHANNEL,
                                self::METHOD,
                            ),
                            'paymentProcessingToken' => 'transient-credential',
                            'cardScheme'             => 'visa',
                        ],
                    ],
                ),
                $context,
            ),
        );
    }
    public function testGooglePayTokenIsBase64EncodedForTheNativeSdk(): void
    {
        $this->profile->setTechnicalName('pcp_google_pay');
        $profile = $this->settings->profile(
            self::METHOD,
            self::CHANNEL,
            Context::createDefaultContext(),
        );
        $token  = '{"protocolVersion":"ECv2","signedMessage":"encrypted-test-data"}';
        $method = (\NetInventors\PayoneCommercePlatform\Tests\Unit\PaymentMethodBuilderFactory::create())->build(
            $profile,
            [],
            ['walletToken' => $token],
            $this->request,
            'https://shop.example/return',
            'reference',
        );
        $sdk = (new \NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentMethodSdkMapper(new \NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CommonSdkMapper()))->map($method);
        self::assertSame(
            $token,
            base64_decode($sdk->getMobilePaymentMethodSpecificInput()->getEncryptedPaymentData(), true),
        );
        self::assertSame(320, $sdk->getMobilePaymentMethodSpecificInput()->getPaymentProductId());
    }
    public function testApplePayMapsTokenNetworkAndConfiguredIntegrationType(): void
    {
        $this->profile->setTechnicalName('pcp_apple_pay');
        $profile = $this->settings->profile(
            self::METHOD,
            self::CHANNEL,
            Context::createDefaultContext(),
        );
        $input = [
            'walletNetwork' => 'MasterCard',
            'walletToken'   => \NetInventors\PayoneCommercePlatform\Tests\Unit\JsonSerializerFactory::create()->encode(
                [
                    'data'      => base64_encode('encrypted-test-data'),
                    'signature' => base64_encode('signature-test-data'),
                    'version'   => 'EC_v1',
                    'header'    => [
                        'ephemeralPublicKey' => base64_encode('key'),
                        'publicKeyHash'      => base64_encode('hash'),
                        'transactionId'      => str_repeat('a', 64),
                    ],
                ],
            ),
        ];
        $method = (\NetInventors\PayoneCommercePlatform\Tests\Unit\PaymentMethodBuilderFactory::create())->build(
            $profile,
            [
                'integrationType' => 'MASS_ENABLEMENT',
                'domainName'      => 'shop.example',
                'displayName'     => 'Test shop',
            ],
            $input,
            $this->request,
            'https://shop.example/return',
            'reference',
        );
        $sdk = (new \NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\PaymentMethodSdkMapper(new \NetInventors\PayoneCommercePlatform\Core\Payone\Mapper\CommonSdkMapper()))->map($method)->getMobilePaymentMethodSpecificInput();
        self::assertSame(
            'MASS_ENABLEMENT',
            $sdk->getPaymentProduct302SpecificInput()->getIntegrationType(),
        );
        self::assertSame('MASTERCARD', $sdk->getPaymentProduct302SpecificInput()->getNetwork()->value);
        self::assertSame('shop.example', $sdk->getPaymentProduct302SpecificInput()->getDomainName());
        self::assertSame(
            'https://shop.example/return',
            $sdk->getThreeDSecure()->getRedirectionData()->getReturnUrl(),
        );
    }
}
