<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Card\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\Card\PaymentHandler\ClickToPayPaymentHandler;

final class ClickToPayPaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = '091eeae87804a761ae65afdcdbe33c5f';

    final public const TECHNICAL_NAME = 'pcp_click_to_pay';

    public function __construct()
    {
        parent::__construct(
            ClickToPayPaymentHandler::class,
            [
                'de-DE' => [
                    'name'        => 'PAYONE Click to Pay',
                    'description' => 'Zahle sicher mit deiner gespeicherten Kreditkarte über Click to Pay.',
                ],
                'en-GB' => [
                    'name'        => 'PAYONE Click to Pay',
                    'description' => 'Pay securely with your saved credit card via Click to Pay.',
                ],
            ],
            810,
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
