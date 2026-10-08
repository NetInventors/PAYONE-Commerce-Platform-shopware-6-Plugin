<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Card\PaymentMethod;

use NetInventors\PayoneCommercePlatform\PaymentMethod\AbstractPcpPaymentMethod;
use NetInventors\PayoneCommercePlatform\Provider\Card\PaymentHandler\CardPaymentHandler;
use NetInventors\PayoneCommercePlatform\Provider\Card\Struct\CardExtraConfig;

final class CardPaymentMethod extends AbstractPcpPaymentMethod
{
    final public const UUID = 'cdb676e092b2a0d91e597e7b710270d4';

    final public const TECHNICAL_NAME = 'pcp_card';

    public function __construct()
    {
        parent::__construct(
            CardPaymentHandler::class,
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
            [
                // General
                'allowedCardSchemes'                      => [],
                'showCardholderName'                      => true,

                // Card field styling (JS client SDK uiConfig)
                'formBgColor'                             => '',
                'formMarginLeft'                          => '',
                'formMarginRight'                         => '',
                'fieldBgColor'                            => '',
                'fieldBorder'                             => '',
                'fieldOutline'                            => '',
                'fieldLabelColor'                         => '',
                'fieldPlaceholderColor'                   => '',
                'fieldTextColor'                          => '',
                'fieldErrorCodeColor'                     => '',
                'fontFamily'                              => '',
                'fontUrl'                                 => '',
                'btnBgColor'                              => '',
                'btnTextColor'                            => '',
                'btnBorderColor'                          => '',
                'separatorColor'                          => '',
                'separatorTextColor'                      => '',
                'inputBorderRadius'                       => '',
                'inputBorderColorDefault'                 => '',
                'inputBorderColorSuccess'                 => '',
                'inputBorderColorError'                   => '',
                'inputFocusOutline'                       => '',
                'inputPadding'                            => '',
                'iconWidth'                               => '',
                'iconPaddingRight'                        => '',
                'fieldSpacingVertical'                    => '',
                'labelMarginBottom'                       => '',
                'inputMarginBottom'                       => '',
                'errorMarginBottom'                       => '',
                'buttonMarginBottom'                      => '',
                'labelStyleFontSize'                      => '',
                'labelStyleFontWeight'                    => '',
                'labelStyleFontSizeMobile'                => '',
                'inputStyleFontSize'                      => '',
                'inputStyleFontWeight'                    => '',
                'inputStyleFontSizeMobile'                => '',
                'errorValidationStyleFontSize'            => '',
                'errorValidationStyleFontWeight'          => '',
                'errorValidationStyleFontSizeMobile'      => '',
                'manualEntryFormLabelStyleFontSize'       => '',
                'manualEntryFormLabelStyleFontWeight'     => '',
                'manualEntryFormLabelStyleFontSizeMobile' => '',
                'checkboxLabelStyleFontSize'              => '',
                'checkboxLabelStyleFontWeight'            => '',
                'checkboxLabelStyleFontSizeMobile'        => '',
                'termsTextStyleFontSize'                  => '',
                'termsTextStyleFontWeight'                => '',
                'termsTextStyleFontSizeMobile'            => '',

                // Custom validation/card-brand icons
                'useCustomValidationIcons'                => false,
                'showCardBrandIcons'                      => false,
                'successIcon'                             => '',
                'errorIcon'                               => '',

                // Raw JSON, mirrors the JS client SDK's per-locale customTextConfig shape
                'customTextConfig'                        => '',

                // Click to Pay
                'enableCTP'                               => false,
                'enableCustomerOnboarding'                => false,
                'merchantPresentationName'                => '',
                'visaSrcInitiatorId'                      => '',
                'visaSrcDpaId'                            => '',
                'visaEncryptionKey'                       => '',
                'visaNModulus'                            => '',
                'mastercardSrcInitiatorId'                => '',
                'mastercardSrcDpaId'                      => '',
                'ctpButtonStyle'                          => 'solid',
                'ctpButtonTextCase'                       => '',
                'ctpButtonAndBadgeColor'                  => '',
                'ctpButtonAndBadgeTextColor'              => '',
                'ctpFontFamily'                           => '',
                'ctpButtonAndInputRadius'                 => '',
                'ctpCardItemRadius'                       => '',
            ],
            CardExtraConfig::class,
            afterOrderEnabled: true,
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
