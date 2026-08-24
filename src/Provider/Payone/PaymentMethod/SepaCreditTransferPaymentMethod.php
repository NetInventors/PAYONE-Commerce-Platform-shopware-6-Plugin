<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Payone\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\Payone\PaymentHandler\SepaCreditTransferPaymentHandler;

final class SepaCreditTransferPaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = '1a9bddaecce1e3cd96923d86c938350b';

    final public const TECHNICAL_NAME = 'pcp_sepa_credit_transfer';

    public function __construct()
    {
        parent::__construct(
            SepaCreditTransferPaymentHandler::class,
            [
                'de-DE' => [
                    'name'        => 'PAYONE SEPA-Überweisung',
                    'description' => 'Bezahle bequem per Überweisung.',
                ],
                'en-GB' => [
                    'name'        => 'PAYONE SEPA Credit Transfer',
                    'description' => 'Pay conveniently via bank transfer.',
                ],
            ],
            1000,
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
