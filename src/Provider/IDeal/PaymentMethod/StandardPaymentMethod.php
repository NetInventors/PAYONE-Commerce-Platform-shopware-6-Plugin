<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\IDeal\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\IDeal\PaymentHandler\StandardPaymentHandler;

final class StandardPaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = '48afdcc616d1de692299b8b1c83c04d3';

    final public const TECHNICAL_NAME = 'pcp_ideal';

    public function __construct()
    {
        parent::__construct(
            StandardPaymentHandler::class,
            [
                'de-DE' => [
                    'name'        => 'PAYONE iDEAL',
                    'description' => 'Überweise schnell und sicher mit deinen Online-Banking-Zugangsdaten.',
                ],
                'en-GB' => [
                    'name'        => 'PAYONE iDEAL',
                    'description' => 'Wire the amount instantly with your online banking credentials.',
                ],
            ],
            1200,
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
