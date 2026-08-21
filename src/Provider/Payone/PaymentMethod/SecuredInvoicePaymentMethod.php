<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Payone\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\Payone\PaymentHandler\SecuredInvoicePaymentHandler;

final class SecuredInvoicePaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = 'f7c55c5a2cc249f1b6690cc011f619af';

    final public const TECHNICAL_NAME = 'pcp_secured_invoice';

    public function __construct()
    {
        parent::__construct(
            SecuredInvoicePaymentHandler::class,
            [
                'de-DE' => [
                    'name'        => 'PAYONE Gesicherter Rechnungskauf',
                    'description' => 'Zahle mit dem gesicherten Rechnungskauf',
                ],
                'en-GB' => [
                    'name'        => 'PAYONE Secured Invoice',
                    'description' => 'Pay with secured open invoice',
                ],
            ],
            600,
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
