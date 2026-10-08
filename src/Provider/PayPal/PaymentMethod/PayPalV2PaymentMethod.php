<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\PayPal\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\PayPal\PaymentHandler\PayPalV2PaymentHandler;
use NetInventors\PayoneCommercePlatform\Provider\PayPal\Struct\PayPalV2ExtraConfig;

final class PayPalV2PaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = '03c0013be63f472b8188c18d26ee81f8';

    final public const TECHNICAL_NAME = 'pcp_paypal_v2';

    public function __construct()
    {
        parent::__construct(
            PayPalV2PaymentHandler::class,
            [
                'de-DE' => [
                    'name'        => 'PAYONE PayPal',
                    'description' => 'Zahlen Sie sicher und bequem mit PayPal.',
                ],
                'en-GB' => [
                    'name'        => 'PAYONE PayPal',
                    'description' => 'Pay easily and secure with PayPal.',
                ],
            ],
            100,
            [
                'addressSelectionAtPayPal' => false,
                'javaScriptSdkFlow'        => false,
            ],
            PayPalV2ExtraConfig::class,
            afterOrderEnabled: true,
        );
    }

    #[\Override]
    public static function getId(): string
    {
        return self::UUID;
    }

    #[\Override]
    public static function getTechnicalName(): string
    {
        return self::TECHNICAL_NAME;
    }
}
