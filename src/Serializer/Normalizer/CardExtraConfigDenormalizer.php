<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Serializer\Normalizer;

use NetInventors\PayoneCommercePlatform\Provider\Card\Struct\CardExtraConfig;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;

final class CardExtraConfigDenormalizer implements DenormalizerInterface
{
    #[\Override]
    public function denormalize(
        $data,
        string $type,
        string|null $format = null,
        array $context = [],
    ): CardExtraConfig {
        if (!\is_array($data)) {
            throw new NotNormalizableValueException(\sprintf(
                'Expected an array to denormalize "%s", got "%s".',
                CardExtraConfig::class,
                \get_debug_type($data),
            ));
        }

        /** @var list<string> $allowedCardSchemes */
        $allowedCardSchemes = \is_array($data['allowedCardSchemes'] ?? null) ? $data['allowedCardSchemes'] : [];

        return new CardExtraConfig(
            allowedCardSchemes: $allowedCardSchemes,
            showCardholderName: (bool) ($data['showCardholderName'] ?? true),
            formBgColor: (string) ($data['formBgColor'] ?? ''),
            formMarginLeft: (string) ($data['formMarginLeft'] ?? ''),
            formMarginRight: (string) ($data['formMarginRight'] ?? ''),
            fieldBgColor: (string) ($data['fieldBgColor'] ?? ''),
            fieldBorder: (string) ($data['fieldBorder'] ?? ''),
            fieldOutline: (string) ($data['fieldOutline'] ?? ''),
            fieldLabelColor: (string) ($data['fieldLabelColor'] ?? ''),
            fieldPlaceholderColor: (string) ($data['fieldPlaceholderColor'] ?? ''),
            fieldTextColor: (string) ($data['fieldTextColor'] ?? ''),
            fieldErrorCodeColor: (string) ($data['fieldErrorCodeColor'] ?? ''),
            fontFamily: (string) ($data['fontFamily'] ?? ''),
            fontUrl: (string) ($data['fontUrl'] ?? ''),
            btnBgColor: (string) ($data['btnBgColor'] ?? ''),
            btnTextColor: (string) ($data['btnTextColor'] ?? ''),
            btnBorderColor: (string) ($data['btnBorderColor'] ?? ''),
            separatorColor: (string) ($data['separatorColor'] ?? ''),
            separatorTextColor: (string) ($data['separatorTextColor'] ?? ''),
            inputBorderRadius: (string) ($data['inputBorderRadius'] ?? ''),
            inputBorderColorDefault: (string) ($data['inputBorderColorDefault'] ?? ''),
            inputBorderColorSuccess: (string) ($data['inputBorderColorSuccess'] ?? ''),
            inputBorderColorError: (string) ($data['inputBorderColorError'] ?? ''),
            inputFocusOutline: (string) ($data['inputFocusOutline'] ?? ''),
            inputPadding: (string) ($data['inputPadding'] ?? ''),
            iconWidth: (string) ($data['iconWidth'] ?? ''),
            iconPaddingRight: (string) ($data['iconPaddingRight'] ?? ''),
            fieldSpacingVertical: (string) ($data['fieldSpacingVertical'] ?? ''),
            labelMarginBottom: (string) ($data['labelMarginBottom'] ?? ''),
            inputMarginBottom: (string) ($data['inputMarginBottom'] ?? ''),
            errorMarginBottom: (string) ($data['errorMarginBottom'] ?? ''),
            buttonMarginBottom: (string) ($data['buttonMarginBottom'] ?? ''),
            labelStyleFontSize: (string) ($data['labelStyleFontSize'] ?? ''),
            labelStyleFontWeight: (string) ($data['labelStyleFontWeight'] ?? ''),
            labelStyleFontSizeMobile: (string) ($data['labelStyleFontSizeMobile'] ?? ''),
            inputStyleFontSize: (string) ($data['inputStyleFontSize'] ?? ''),
            inputStyleFontWeight: (string) ($data['inputStyleFontWeight'] ?? ''),
            inputStyleFontSizeMobile: (string) ($data['inputStyleFontSizeMobile'] ?? ''),
            errorValidationStyleFontSize: (string) ($data['errorValidationStyleFontSize'] ?? ''),
            errorValidationStyleFontWeight: (string) ($data['errorValidationStyleFontWeight'] ?? ''),
            errorValidationStyleFontSizeMobile: (string) ($data['errorValidationStyleFontSizeMobile'] ?? ''),
            manualEntryFormLabelStyleFontSize: (string) ($data['manualEntryFormLabelStyleFontSize'] ?? ''),
            manualEntryFormLabelStyleFontWeight: (string) ($data['manualEntryFormLabelStyleFontWeight'] ?? ''),
            manualEntryFormLabelStyleFontSizeMobile: (string) ($data['manualEntryFormLabelStyleFontSizeMobile'] ?? ''),
            checkboxLabelStyleFontSize: (string) ($data['checkboxLabelStyleFontSize'] ?? ''),
            checkboxLabelStyleFontWeight: (string) ($data['checkboxLabelStyleFontWeight'] ?? ''),
            checkboxLabelStyleFontSizeMobile: (string) ($data['checkboxLabelStyleFontSizeMobile'] ?? ''),
            termsTextStyleFontSize: (string) ($data['termsTextStyleFontSize'] ?? ''),
            termsTextStyleFontWeight: (string) ($data['termsTextStyleFontWeight'] ?? ''),
            termsTextStyleFontSizeMobile: (string) ($data['termsTextStyleFontSizeMobile'] ?? ''),
            useCustomValidationIcons: (bool) ($data['useCustomValidationIcons'] ?? false),
            showCardBrandIcons: (bool) ($data['showCardBrandIcons'] ?? false),
            successIcon: (string) ($data['successIcon'] ?? ''),
            errorIcon: (string) ($data['errorIcon'] ?? ''),
            customTextConfig: (string) ($data['customTextConfig'] ?? ''),
            enableCTP: (bool) ($data['enableCTP'] ?? false),
            enableCustomerOnboarding: (bool) ($data['enableCustomerOnboarding'] ?? false),
            merchantPresentationName: (string) ($data['merchantPresentationName'] ?? ''),
            visaSrcInitiatorId: (string) ($data['visaSrcInitiatorId'] ?? ''),
            visaSrcDpaId: (string) ($data['visaSrcDpaId'] ?? ''),
            visaEncryptionKey: (string) ($data['visaEncryptionKey'] ?? ''),
            visaNModulus: (string) ($data['visaNModulus'] ?? ''),
            mastercardSrcInitiatorId: (string) ($data['mastercardSrcInitiatorId'] ?? ''),
            mastercardSrcDpaId: (string) ($data['mastercardSrcDpaId'] ?? ''),
            ctpButtonStyle: (string) ($data['ctpButtonStyle'] ?? 'solid'),
            ctpButtonTextCase: (string) ($data['ctpButtonTextCase'] ?? ''),
            ctpButtonAndBadgeColor: (string) ($data['ctpButtonAndBadgeColor'] ?? ''),
            ctpButtonAndBadgeTextColor: (string) ($data['ctpButtonAndBadgeTextColor'] ?? ''),
            ctpFontFamily: (string) ($data['ctpFontFamily'] ?? ''),
            ctpButtonAndInputRadius: (string) ($data['ctpButtonAndInputRadius'] ?? ''),
            ctpCardItemRadius: (string) ($data['ctpCardItemRadius'] ?? ''),
        );
    }

    #[\Override]
    public function supportsDenormalization($data, string $type, string|null $format = null, array $context = []): bool
    {
        return CardExtraConfig::class === $type;
    }

    #[\Override]
    public function getSupportedTypes(string|null $format): array
    {
        return [ CardExtraConfig::class => false ];
    }
}
