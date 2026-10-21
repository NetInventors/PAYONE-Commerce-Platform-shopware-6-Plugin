<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Framework\Struct\ArrayStruct;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;

final class StorefrontTemplateTest extends TestCase
{
    public function testPaymentFieldsBelongToCheckoutFormAndPublicJsonIsEscaped(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 2) . '/src/Resources/views'));

        foreach (['trans', 'sw_sanitize'] as $filter) {
            $twig->addFilter(new TwigFilter($filter, static fn (string $value): string => $value));
        }
        $options = [
            'method' => 'pcp_secured_direct_debit',
            'csrf'   => 'nonce',
            'email'  => '"><script>alert(1)</script>',
            'extra'  => [
                'creditorId'   => 'DE98ZZZ09999999999',
                'bnplTermsUrl' => 'https://example.invalid/terms',
            ],
        ];
        $html = $twig->render(
            'storefront/component/payment/pcp-input.html.twig',
            [
                'page' => [
                    'extensions' => [
                        'pcp' => new ArrayStruct($options + ['serialized' => JsonSerializerFactory::create()->encode($options)]),
                    ],
                ],
            ],
        );
        $document = new \DOMDocument();
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        self::assertSame(0, $xpath->query('//script')->length);
        self::assertSame(6, $xpath->query('//input[@form="confirmOrderForm"]')->length);
        self::assertSame(5, $xpath->query('//input[@required]')->length);
        $element = $xpath->query('//*[@data-pcp-payment]')->item(0);
        self::assertSame(
            $options,
            \NetInventors\PayoneCommercePlatform\Tests\Unit\JsonSerializerFactory::create()->decodeArray($element->getAttribute('data-pcp-payment-options')),
        );
    }

    public function testApplePayButtonIsOnlyRenderedForAnAvailableApplePay(): void
    {
        $twig   = new Environment(new FilesystemLoader(__DIR__ . '/../../src/Resources/views'));
        $render = static fn (array $pcp): string => $twig->render(
            'storefront/component/payment/pcp-apple-pay-button.html.twig',
            ['page' => ['extensions' => ['pcp' => new ArrayStruct($pcp)]], 'app' => ['request' => ['locale' => 'de-DE']]],
        );

        $html = $render(['method' => 'pcp_apple_pay']);
        self::assertStringContainsString('src="https://applepay.cdn-apple.com/jsapi/1.latest/apple-pay-sdk.js"', $html);
        self::assertMatchesRegularExpression('/<apple-pay-button[^>]*data-pcp-apple-pay-button[^>]*locale="de-DE"[^>]*hidden/s', $html);

        self::assertSame('', trim($render(['method' => 'pcp_apple_pay', 'unavailable' => true])));
        self::assertSame('', trim($render(['method' => 'pcp_google_pay'])));
    }
}
