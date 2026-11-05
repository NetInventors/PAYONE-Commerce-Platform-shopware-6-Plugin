<?php

declare(strict_types=1);

namespace PayoneCommercePlatform\Shopware6\Provider\Card;

use PayoneCommercePlatform\Shopware6\Provider\Card\Struct\CardExtraConfig;

/**
 * Click to Pay has no switch of its own: it is offered once the scheme data from the PAYONE onboarding is complete
 * for Visa or Mastercard. The admin only accepts complete scheme blocks.
 */
final class ClickToPay
{
    public static function configured(CardExtraConfig $config): bool
    {
        $filled = static function (string ...$values): bool {
            foreach ($values as $value) {
                if ('' === trim($value)) {
                    return false;
                }
            }

            return true;
        };

        return $filled($config->merchantPresentationName)
            && ($filled($config->visaSrcInitiatorId, $config->visaSrcDpaId, $config->visaEncryptionKey, $config->visaNModulus)
                || $filled($config->mastercardSrcInitiatorId, $config->mastercardSrcDpaId));
    }
}
