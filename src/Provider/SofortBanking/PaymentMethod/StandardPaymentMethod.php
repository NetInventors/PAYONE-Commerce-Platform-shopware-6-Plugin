<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\SofortBanking\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\SofortBanking\PaymentHandler\StandardPaymentHandler;

final class StandardPaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = 'b34a9c0bd0891116cd1a88ab46e07743';

    final public const TECHNICAL_NAME = 'pcp_sofort_banking';

    public function __construct()
    {
        parent::__construct(
            StandardPaymentHandler::class,
            [
                'de-DE' => [
                    'name'        => 'PAYONE Sofortüberweisung',
                    'description' => 'Überweise schnell und sicher mit deinen Online-Banking-Zugangsdaten.',
                ],
                'en-GB' => [
                    'name'        => 'PAYONE Sofort',
                    'description' => 'Wire the amount instantly with your online banking credentials.',
                ],
            ],
            1300,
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
