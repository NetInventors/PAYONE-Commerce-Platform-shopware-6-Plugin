<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Payone\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\Payone\PaymentHandler\PayoneInvoicePaymentHandler;

final class PayoneInvoicePaymentMethod extends AbstractPcpPaymentMethod
{
    public const UUID = 'bfcab847e8674d99882a057f74d0fab7';

    public const TECHNICAL_NAME = 'pcp_invoice';

    public function __construct()
    {
        parent::__construct(
            PayoneInvoicePaymentHandler::class,
            [
                'de-DE' => ['name' => 'Rechnung', 'description' => 'Zahle per Rechnung.'],
                'en-GB' => ['name' => 'Invoice', 'description' => 'Pay by invoice.'],
            ],
            650,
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
