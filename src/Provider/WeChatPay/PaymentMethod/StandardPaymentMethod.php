<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\WeChatPay\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\WeChatPay\PaymentHandler\StandardPaymentHandler;

final class StandardPaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = '764302ca1cc2c519e69091268874fc97';

    final public const TECHNICAL_NAME = 'pcp_wechat_pay';

    public function __construct()
    {
        parent::__construct(
            StandardPaymentHandler::class,
            [
                'de-DE' => [
                    'name'        => 'PAYONE WeChat Pay',
                    'description' => 'Zahle sicher und geschützt mit WeChat Pay',
                ],
                'en-GB' => [
                    'name'        => 'PAYONE WeChat Pay',
                    'description' => 'Pay save and secured with WeChat Pay',
                ],
            ],
            1500,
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
