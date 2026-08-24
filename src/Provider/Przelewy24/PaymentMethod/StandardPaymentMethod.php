<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Przelewy24\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\Przelewy24\PaymentHandler\StandardPaymentHandler;

final class StandardPaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = '7371442e1d677b62431ec25cdf3ef6e0';

    final public const TECHNICAL_NAME = 'pcp_przelewy24';

    public function __construct()
    {
        parent::__construct(
            StandardPaymentHandler::class,
            [
                'de-DE' => [
                    'name'        => 'PAYONE Przelewy24',
                    'description' => 'Zahle sicher und geschützt mit P24',
                ],
                'en-GB' => [
                    'name'        => 'PAYONE Przelewy24',
                    'description' => 'Pay save and secured with P24',
                ],
            ],
            1400,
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
