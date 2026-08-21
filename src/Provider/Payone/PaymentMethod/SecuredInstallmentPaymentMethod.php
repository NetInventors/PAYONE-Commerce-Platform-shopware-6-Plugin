<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Payone\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\Payone\PaymentHandler\SecuredInstallmentPaymentHandler;

final class SecuredInstallmentPaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = '3d16edc3f0c149ea9f71c5f0c6c19773';

    final public const TECHNICAL_NAME = 'pcp_secured_installment';

    public function __construct()
    {
        parent::__construct(
            SecuredInstallmentPaymentHandler::class,
            [
                'de-DE' => [
                    'name'        => 'PAYONE Gesicherter Ratenkauf',
                    'description' => 'Zahle mit dem gesicherten Ratenkauf',
                ],
                'en-GB' => [
                    'name'        => 'PAYONE Secured Installment',
                    'description' => 'Pay with secured installment',
                ],
            ],
            700,
            [
                'allowDifferentShippingAddress' => false,
            ],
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
