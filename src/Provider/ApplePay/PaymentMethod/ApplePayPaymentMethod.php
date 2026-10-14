<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\ApplePay\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\ApplePay\PaymentHandler\ApplePayPaymentHandler;
use NetInventors\PayoneCommercePlatform\Provider\ApplePay\Struct\ApplePayExtraConfig;

final class ApplePayPaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = '9286b2edca85cf10f787b94e0a791c59';

    final public const TECHNICAL_NAME = 'pcp_apple_pay';

    public function __construct()
    {
        parent::__construct(
            ApplePayPaymentHandler::class,
            [
                'de-DE' => [
                    'name'        => 'PAYONE Apple Pay',
                    'description' => 'Zahle sicher und bequem mit Apple Pay',
                ],
                'en-GB' => [
                    'name'        => 'PAYONE Apple Pay',
                    'description' => 'Pay securely and conveniently with Apple Pay',
                ],
            ],
            300,
            [
                'merchantIdentifier'               => '',
                'displayName'                      => '',
                'integrationType'                  => 'MERCHANT_CERTIFICATE',
                'domainName'                       => '',
                'supportedNetworks'                => ['visa', 'masterCard', 'girocard'],
                'merchantCertificatePath'          => '',
                'merchantPrivateKeyPath'           => '',
                'merchantPrivateKeyPassphrase'     => '',
                'domainAssociation'                => '',
            ],
            ApplePayExtraConfig::class,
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
