<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\ApplePay;

use UAParser\Parser;

/**
 * Safari offers Apple Pay natively; Chrome and Firefox get it through Apple's JS SDK (payment on the iPhone via
 * QR code). Same browser list as the PayonePayment plugin.
 */
final readonly class ApplePayBrowserSupport
{
    private const FAMILIES = [
        'safari',
        'mobile safari',
        'chrome',
        'chrome mobile',
        'firefox',
        'firefox mobile',
    ];

    public function supports(string|null $userAgent): bool
    {
        if (null === $userAgent || '' === $userAgent) {
            return false;
        }

        return in_array(strtolower(Parser::create()->parse($userAgent)->ua->family), self::FAMILIES, true);
    }
}
