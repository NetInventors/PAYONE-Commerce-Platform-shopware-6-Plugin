<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Card;

/**
 * Click to Pay has no switch of its own: it is offered once the scheme data from the PAYONE onboarding is complete
 * for Visa or Mastercard. The admin only accepts complete scheme blocks.
 */
final class ClickToPay
{
    /** @param array<array-key, mixed> $extra the card profile's extra config */
    public static function configured(array $extra): bool
    {
        $filled = static function (string ...$keys) use ($extra): bool {
            foreach ($keys as $key) {
                $value = $extra[$key] ?? null;

                if (!is_string($value) || '' === trim($value)) {
                    return false;
                }
            }

            return true;
        };

        return $filled('merchantPresentationName')
            && ($filled('visaSrcInitiatorId', 'visaSrcDpaId', 'visaEncryptionKey', 'visaNModulus')
                || $filled('mastercardSrcInitiatorId', 'mastercardSrcDpaId'));
    }
}
