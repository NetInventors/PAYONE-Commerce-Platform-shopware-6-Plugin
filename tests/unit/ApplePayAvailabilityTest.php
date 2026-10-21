<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Unit;

use NetInventors\PayoneCommercePlatform\Integration\Payment\PaymentSettings;
use NetInventors\PayoneCommercePlatform\Integration\Security\AppleMerchantValidator;
use NetInventors\PayoneCommercePlatform\Provider\ApplePay\ApplePayBrowserSupport;
use NetInventors\PayoneCommercePlatform\Provider\ApplePay\Struct\ApplePayExtraConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;

class ApplePayAvailabilityTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/pcp-apple-' . bin2hex(random_bytes(4));
        mkdir($this->projectDir . '/public', 0o777, true);
        mkdir($this->projectDir . '/config/apple-pay', 0o777, true);
        touch($this->projectDir . '/config/apple-pay/merchant_id.pem');
        touch($this->projectDir . '/config/apple-pay/merchant_id.key');
        touch($this->projectDir . '/public/merchant_id.key');
    }

    protected function tearDown(): void
    {
        foreach (['config/apple-pay/merchant_id.pem', 'config/apple-pay/merchant_id.key', 'public/merchant_id.key'] as $file) {
            unlink($this->projectDir . '/' . $file);
        }

        foreach (['config/apple-pay', 'config', 'public', ''] as $dir) {
            rmdir($this->projectDir . '/' . $dir);
        }
    }

    /** @return iterable<string, array{string|null, bool}> */
    public static function userAgents(): iterable
    {
        yield 'Safari on macOS' => ['Mozilla/5.0 (Macintosh; Intel Mac OS X 14_6) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.6 Safari/605.1.15', true];
        yield 'Safari on iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.6 Mobile/15E148 Safari/604.1', true];
        yield 'Chrome on Linux' => ['Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', true];
        yield 'Chrome on Android' => ['Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Mobile Safari/537.36', true];
        yield 'Firefox on Windows' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:131.0) Gecko/20100101 Firefox/131.0', true];
        yield 'Firefox on Android' => ['Mozilla/5.0 (Android 14; Mobile; rv:131.0) Gecko/131.0 Firefox/131.0', true];
        // ua-parser reports these as "Chrome Mobile iOS" and "Firefox iOS", which the PayonePayment plugin leaves out.
        yield 'Chrome on iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) CriOS/129.0.6668.69 Mobile/15E148 Safari/604.1', false];
        yield 'Firefox on iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) FxiOS/131.0 Mobile/15E148 Safari/605.1.15', false];
        yield 'in-app browser on iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_5 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 [FBAN/FBIOS;FBAV/480.0.0.0]', false];
        yield 'Android web view' => ['Mozilla/5.0 (Linux; Android 14; Pixel 8 Build/AP2A; wv) AppleWebKit/537.36 (KHTML, like Gecko) Version/4.0 Chrome/129.0.6668.81 Mobile Safari/537.36', false];
        yield 'Googlebot smartphone' => ['Mozilla/5.0 (Linux; Android 6.0.1; Nexus 5X Build/MMB29P) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.6613.137 Mobile Safari/537.36 (compatible; Googlebot/2.1; +http://www.google.com/bot.html)', false];
        yield 'Edge' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36 Edg/141.0.0.0', false];
        yield 'Opera' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36 OPR/115.0.0.0', false];
        yield 'Samsung Internet' => ['Mozilla/5.0 (Linux; Android 14; SM-S921B) AppleWebKit/537.36 (KHTML, like Gecko) SamsungBrowser/26.0 Chrome/122.0.0.0 Mobile Safari/537.36', false];
        yield 'no user agent' => [null, false];
    }

    #[DataProvider('userAgents')]
    public function testApplePayIsOnlyOfferedInTheBrowsersOfThePayonePaymentPlugin(string|null $userAgent, bool $supported): void
    {
        self::assertSame($supported, (new ApplePayBrowserSupport())->supports($userAgent));
    }

    public function testMerchantCertificateSetupCountsAsConfigured(): void
    {
        self::assertTrue($this->validator()->isConfigured($this->config()));
    }

    public function testIncompleteOrUnusableSetupsAreNotConfigured(): void
    {
        $validator = $this->validator();

        // PCP offers no session validation for mass enablement.
        self::assertFalse($validator->isConfigured($this->config(integrationType: 'MASS_ENABLEMENT')));
        self::assertFalse($validator->isConfigured($this->config(merchantIdentifier: '')));
        self::assertFalse($validator->isConfigured($this->config(displayName: '')));
        self::assertFalse($validator->isConfigured($this->config(domainName: 'not a domain')));
        self::assertFalse($validator->isConfigured($this->config(certificate: 'config/apple-pay/missing.pem')));
        self::assertFalse($validator->isConfigured($this->config(key: 'public/merchant_id.key')));
    }

    private function validator(): AppleMerchantValidator
    {
        // isConfigured() only reads the given profile config, not the payment settings.
        $settings = (new \ReflectionClass(PaymentSettings::class))->newInstanceWithoutConstructor();

        return new AppleMerchantValidator($settings, $this->projectDir, new MockHttpClient(), JsonSerializerFactory::create());
    }

    private function config(
        string $integrationType = 'MERCHANT_CERTIFICATE',
        string $merchantIdentifier = 'merchant.de.example.shop',
        string $displayName = 'Example Shop',
        string $domainName = 'shop.example.de',
        string $certificate = 'config/apple-pay/merchant_id.pem',
        string $key = 'config/apple-pay/merchant_id.key',
    ): ApplePayExtraConfig {
        return new ApplePayExtraConfig(
            $merchantIdentifier,
            $displayName,
            $integrationType,
            $domainName,
            ['visa', 'masterCard'],
            $this->projectDir . '/' . $certificate,
            $this->projectDir . '/' . $key,
            '',
        );
    }
}
