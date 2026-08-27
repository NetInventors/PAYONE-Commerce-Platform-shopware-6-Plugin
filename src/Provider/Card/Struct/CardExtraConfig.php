<?php

declare(strict_types=1);

namespace NetInventors\PayoneCommercePlatform\Provider\Card\Struct;

use NetInventors\PayoneCommercePlatform\Struct\PcpExtraConfigInterface;

final readonly class CardExtraConfig implements PcpExtraConfigInterface
{
    /**
     * @param list<string> $allowedCardSchemes
     */
    public function __construct(
        private array $allowedCardSchemes,
        private bool $showCardholderName,
        private string $formBgColor,
        private string $formMarginLeft,
        private string $formMarginRight,
        private string $fieldBgColor,
        private string $fieldBorder,
        private string $fieldOutline,
        private string $fieldLabelColor,
        private string $fieldPlaceholderColor,
        private string $fieldTextColor,
        private string $fieldErrorCodeColor,
        private string $fontFamily,
        private string $fontUrl,
        private string $btnBgColor,
        private string $btnTextColor,
        private string $btnBorderColor,
        private string $separatorColor,
        private string $separatorTextColor,
        private string $inputBorderRadius,
        private string $inputBorderColorDefault,
        private string $inputBorderColorSuccess,
        private string $inputBorderColorError,
        private string $inputFocusOutline,
        private string $inputPadding,
        private string $iconWidth,
        private string $iconPaddingRight,
        private string $fieldSpacingVertical,
        private string $labelMarginBottom,
        private string $inputMarginBottom,
        private string $errorMarginBottom,
        private string $buttonMarginBottom,
        private string $labelStyleFontSize,
        private string $labelStyleFontWeight,
        private string $labelStyleFontSizeMobile,
        private string $inputStyleFontSize,
        private string $inputStyleFontWeight,
        private string $inputStyleFontSizeMobile,
        private string $errorValidationStyleFontSize,
        private string $errorValidationStyleFontWeight,
        private string $errorValidationStyleFontSizeMobile,
        private string $manualEntryFormLabelStyleFontSize,
        private string $manualEntryFormLabelStyleFontWeight,
        private string $manualEntryFormLabelStyleFontSizeMobile,
        private string $checkboxLabelStyleFontSize,
        private string $checkboxLabelStyleFontWeight,
        private string $checkboxLabelStyleFontSizeMobile,
        private string $termsTextStyleFontSize,
        private string $termsTextStyleFontWeight,
        private string $termsTextStyleFontSizeMobile,
        private bool $useCustomValidationIcons,
        private bool $showCardBrandIcons,
        private string $successIcon,
        private string $errorIcon,
        private string $customTextConfig,
        private bool $enableCTP,
        private bool $enableCustomerOnboarding,
        private string $merchantPresentationName,
        private string $visaSrcInitiatorId,
        private string $visaSrcDpaId,
        private string $visaEncryptionKey,
        private string $visaNModulus,
        private string $mastercardSrcInitiatorId,
        private string $mastercardSrcDpaId,
        private string $ctpButtonStyle,
        private string $ctpButtonTextCase,
        private string $ctpButtonAndBadgeColor,
        private string $ctpButtonAndBadgeTextColor,
        private string $ctpFontFamily,
        private string $ctpButtonAndInputRadius,
        private string $ctpCardItemRadius,
    ) {
    }

    /**
     * @return list<string>
     *
     * @psalm-mutation-free
     */
    public function getAllowedCardSchemes(): array
    {
        return $this->allowedCardSchemes;
    }

    /**
     * @psalm-mutation-free
     */
    public function isShowCardholderName(): bool
    {
        return $this->showCardholderName;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFormBgColor(): string
    {
        return $this->formBgColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFormMarginLeft(): string
    {
        return $this->formMarginLeft;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFormMarginRight(): string
    {
        return $this->formMarginRight;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFieldBgColor(): string
    {
        return $this->fieldBgColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFieldBorder(): string
    {
        return $this->fieldBorder;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFieldOutline(): string
    {
        return $this->fieldOutline;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFieldLabelColor(): string
    {
        return $this->fieldLabelColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFieldPlaceholderColor(): string
    {
        return $this->fieldPlaceholderColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFieldTextColor(): string
    {
        return $this->fieldTextColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFieldErrorCodeColor(): string
    {
        return $this->fieldErrorCodeColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFontFamily(): string
    {
        return $this->fontFamily;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFontUrl(): string
    {
        return $this->fontUrl;
    }

    /**
     * @psalm-mutation-free
     */
    public function getBtnBgColor(): string
    {
        return $this->btnBgColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getBtnTextColor(): string
    {
        return $this->btnTextColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getBtnBorderColor(): string
    {
        return $this->btnBorderColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getSeparatorColor(): string
    {
        return $this->separatorColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getSeparatorTextColor(): string
    {
        return $this->separatorTextColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getInputBorderRadius(): string
    {
        return $this->inputBorderRadius;
    }

    /**
     * @psalm-mutation-free
     */
    public function getInputBorderColorDefault(): string
    {
        return $this->inputBorderColorDefault;
    }

    /**
     * @psalm-mutation-free
     */
    public function getInputBorderColorSuccess(): string
    {
        return $this->inputBorderColorSuccess;
    }

    /**
     * @psalm-mutation-free
     */
    public function getInputBorderColorError(): string
    {
        return $this->inputBorderColorError;
    }

    /**
     * @psalm-mutation-free
     */
    public function getInputFocusOutline(): string
    {
        return $this->inputFocusOutline;
    }

    /**
     * @psalm-mutation-free
     */
    public function getInputPadding(): string
    {
        return $this->inputPadding;
    }

    /**
     * @psalm-mutation-free
     */
    public function getIconWidth(): string
    {
        return $this->iconWidth;
    }

    /**
     * @psalm-mutation-free
     */
    public function getIconPaddingRight(): string
    {
        return $this->iconPaddingRight;
    }

    /**
     * @psalm-mutation-free
     */
    public function getFieldSpacingVertical(): string
    {
        return $this->fieldSpacingVertical;
    }

    /**
     * @psalm-mutation-free
     */
    public function getLabelMarginBottom(): string
    {
        return $this->labelMarginBottom;
    }

    /**
     * @psalm-mutation-free
     */
    public function getInputMarginBottom(): string
    {
        return $this->inputMarginBottom;
    }

    /**
     * @psalm-mutation-free
     */
    public function getErrorMarginBottom(): string
    {
        return $this->errorMarginBottom;
    }

    /**
     * @psalm-mutation-free
     */
    public function getButtonMarginBottom(): string
    {
        return $this->buttonMarginBottom;
    }

    /**
     * @psalm-mutation-free
     */
    public function getLabelStyleFontSize(): string
    {
        return $this->labelStyleFontSize;
    }

    /**
     * @psalm-mutation-free
     */
    public function getLabelStyleFontWeight(): string
    {
        return $this->labelStyleFontWeight;
    }

    /**
     * @psalm-mutation-free
     */
    public function getLabelStyleFontSizeMobile(): string
    {
        return $this->labelStyleFontSizeMobile;
    }

    /**
     * @psalm-mutation-free
     */
    public function getInputStyleFontSize(): string
    {
        return $this->inputStyleFontSize;
    }

    /**
     * @psalm-mutation-free
     */
    public function getInputStyleFontWeight(): string
    {
        return $this->inputStyleFontWeight;
    }

    /**
     * @psalm-mutation-free
     */
    public function getInputStyleFontSizeMobile(): string
    {
        return $this->inputStyleFontSizeMobile;
    }

    /**
     * @psalm-mutation-free
     */
    public function getErrorValidationStyleFontSize(): string
    {
        return $this->errorValidationStyleFontSize;
    }

    /**
     * @psalm-mutation-free
     */
    public function getErrorValidationStyleFontWeight(): string
    {
        return $this->errorValidationStyleFontWeight;
    }

    /**
     * @psalm-mutation-free
     */
    public function getErrorValidationStyleFontSizeMobile(): string
    {
        return $this->errorValidationStyleFontSizeMobile;
    }

    /**
     * @psalm-mutation-free
     */
    public function getManualEntryFormLabelStyleFontSize(): string
    {
        return $this->manualEntryFormLabelStyleFontSize;
    }

    /**
     * @psalm-mutation-free
     */
    public function getManualEntryFormLabelStyleFontWeight(): string
    {
        return $this->manualEntryFormLabelStyleFontWeight;
    }

    /**
     * @psalm-mutation-free
     */
    public function getManualEntryFormLabelStyleFontSizeMobile(): string
    {
        return $this->manualEntryFormLabelStyleFontSizeMobile;
    }

    /**
     * @psalm-mutation-free
     */
    public function getCheckboxLabelStyleFontSize(): string
    {
        return $this->checkboxLabelStyleFontSize;
    }

    /**
     * @psalm-mutation-free
     */
    public function getCheckboxLabelStyleFontWeight(): string
    {
        return $this->checkboxLabelStyleFontWeight;
    }

    /**
     * @psalm-mutation-free
     */
    public function getCheckboxLabelStyleFontSizeMobile(): string
    {
        return $this->checkboxLabelStyleFontSizeMobile;
    }

    /**
     * @psalm-mutation-free
     */
    public function getTermsTextStyleFontSize(): string
    {
        return $this->termsTextStyleFontSize;
    }

    /**
     * @psalm-mutation-free
     */
    public function getTermsTextStyleFontWeight(): string
    {
        return $this->termsTextStyleFontWeight;
    }

    /**
     * @psalm-mutation-free
     */
    public function getTermsTextStyleFontSizeMobile(): string
    {
        return $this->termsTextStyleFontSizeMobile;
    }

    /**
     * @psalm-mutation-free
     */
    public function isUseCustomValidationIcons(): bool
    {
        return $this->useCustomValidationIcons;
    }

    /**
     * @psalm-mutation-free
     */
    public function isShowCardBrandIcons(): bool
    {
        return $this->showCardBrandIcons;
    }

    /**
     * @psalm-mutation-free
     */
    public function getSuccessIcon(): string
    {
        return $this->successIcon;
    }

    /**
     * @psalm-mutation-free
     */
    public function getErrorIcon(): string
    {
        return $this->errorIcon;
    }

    /**
     * @psalm-mutation-free
     */
    public function getCustomTextConfig(): string
    {
        return $this->customTextConfig;
    }

    /**
     * @psalm-mutation-free
     */
    public function isEnableCTP(): bool
    {
        return $this->enableCTP;
    }

    /**
     * @psalm-mutation-free
     */
    public function isEnableCustomerOnboarding(): bool
    {
        return $this->enableCustomerOnboarding;
    }

    /**
     * @psalm-mutation-free
     */
    public function getMerchantPresentationName(): string
    {
        return $this->merchantPresentationName;
    }

    /**
     * @psalm-mutation-free
     */
    public function getVisaSrcInitiatorId(): string
    {
        return $this->visaSrcInitiatorId;
    }

    /**
     * @psalm-mutation-free
     */
    public function getVisaSrcDpaId(): string
    {
        return $this->visaSrcDpaId;
    }

    /**
     * @psalm-mutation-free
     */
    public function getVisaEncryptionKey(): string
    {
        return $this->visaEncryptionKey;
    }

    /**
     * @psalm-mutation-free
     */
    public function getVisaNModulus(): string
    {
        return $this->visaNModulus;
    }

    /**
     * @psalm-mutation-free
     */
    public function getMastercardSrcInitiatorId(): string
    {
        return $this->mastercardSrcInitiatorId;
    }

    /**
     * @psalm-mutation-free
     */
    public function getMastercardSrcDpaId(): string
    {
        return $this->mastercardSrcDpaId;
    }

    /**
     * @psalm-mutation-free
     */
    public function getCtpButtonStyle(): string
    {
        return $this->ctpButtonStyle;
    }

    /**
     * @psalm-mutation-free
     */
    public function getCtpButtonTextCase(): string
    {
        return $this->ctpButtonTextCase;
    }

    /**
     * @psalm-mutation-free
     */
    public function getCtpButtonAndBadgeColor(): string
    {
        return $this->ctpButtonAndBadgeColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getCtpButtonAndBadgeTextColor(): string
    {
        return $this->ctpButtonAndBadgeTextColor;
    }

    /**
     * @psalm-mutation-free
     */
    public function getCtpFontFamily(): string
    {
        return $this->ctpFontFamily;
    }

    /**
     * @psalm-mutation-free
     */
    public function getCtpButtonAndInputRadius(): string
    {
        return $this->ctpButtonAndInputRadius;
    }

    /**
     * @psalm-mutation-free
     */
    public function getCtpCardItemRadius(): string
    {
        return $this->ctpCardItemRadius;
    }
}
