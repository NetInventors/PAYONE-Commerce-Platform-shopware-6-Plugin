<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Card\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\Card\PaymentHandler\StandardPaymentHandler;

final class StandardPaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = 'cdb676e092b2a0d91e597e7b710270d4';

    final public const TECHNICAL_NAME = 'pcp_card';

    public function __construct()
    {
        parent::__construct(
            StandardPaymentHandler::class,
            [
                'de-DE' => [
                    'name'        => 'PAYONE Kreditkarte',
                    'description' => 'Zahle sicher mit deiner Kreditkarte',
                ],
                'en-GB' => [
                    'name'        => 'PAYONE Credit Card',
                    'description' => 'Pay securely with your credit card',
                ],
            ],
            800,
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
