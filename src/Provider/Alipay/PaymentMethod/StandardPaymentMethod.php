<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Alipay\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\Alipay\PaymentHandler\StandardPaymentHandler;

final class StandardPaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = 'fe929f97afadbc40cff35e147233549e';

    final public const TECHNICAL_NAME = 'pcp_alipay';

    public function __construct()
    {
        parent::__construct(
            StandardPaymentHandler::class,
            [
                'de-DE' => [
                    'name'        => 'PAYONE Alipay',
                    'description' => 'Zahle sicher und geschützt mit Alipay',
                ],
                'en-GB' => [
                    'name'        => 'PAYONE Alipay',
                    'description' => 'Pay save and secured with Alipay',
                ],
            ],
            1100,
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
