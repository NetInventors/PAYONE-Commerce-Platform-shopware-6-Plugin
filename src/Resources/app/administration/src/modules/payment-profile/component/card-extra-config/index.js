import template from './template.html.twig';

const { Component }     = Shopware;
const { ShopwareError } = Shopware.Classes;

// Every field here defaults to '' in PaymentMethod\Card\CardPaymentMethod::getDefaultExtraConfig() —
// used only to decide whether the styling cards should start expanded, never sent anywhere.
const STYLING_STRING_FIELDS = [
    'formBgColor', 'formMarginLeft', 'formMarginRight', 'fieldBgColor', 'fieldBorder', 'fieldOutline',
    'fieldLabelColor', 'fieldPlaceholderColor', 'fieldTextColor', 'fieldErrorCodeColor', 'fontFamily',
    'fontUrl', 'btnBgColor', 'btnTextColor', 'btnBorderColor', 'separatorColor', 'separatorTextColor',
    'inputBorderRadius', 'inputBorderColorDefault', 'inputBorderColorSuccess', 'inputBorderColorError',
    'inputFocusOutline', 'inputPadding', 'iconWidth', 'iconPaddingRight', 'fieldSpacingVertical',
    'labelMarginBottom', 'inputMarginBottom', 'errorMarginBottom', 'buttonMarginBottom',
    'labelStyleFontSize', 'labelStyleFontWeight', 'labelStyleFontSizeMobile',
    'inputStyleFontSize', 'inputStyleFontWeight', 'inputStyleFontSizeMobile',
    'errorValidationStyleFontSize', 'errorValidationStyleFontWeight', 'errorValidationStyleFontSizeMobile',
    'manualEntryFormLabelStyleFontSize', 'manualEntryFormLabelStyleFontWeight', 'manualEntryFormLabelStyleFontSizeMobile',
    'checkboxLabelStyleFontSize', 'checkboxLabelStyleFontWeight', 'checkboxLabelStyleFontSizeMobile',
    'termsTextStyleFontSize', 'termsTextStyleFontWeight', 'termsTextStyleFontSizeMobile',
    'successIcon', 'errorIcon', 'customTextConfig',
];

// Click to Pay is offered once one of these blocks is complete, see Integration\Storefront\CheckoutOptions.
const CTP_SCHEMES = [
    ['visaSrcInitiatorId', 'visaSrcDpaId', 'visaEncryptionKey', 'visaNModulus'],
    ['mastercardSrcInitiatorId', 'mastercardSrcDpaId'],
];

Component.register('payone-commerce-platform-card-extra-config', {
    template,

    directives: {
        // Chrome otherwise fills a saved admin login into the Click to Pay fields, which would switch it on.
        // The meteor fields do not pass autocomplete on to their input.
        noAutofill: {
            mounted(el) {
                el.querySelectorAll('input').forEach((input) => {
                    input.setAttribute('autocomplete', 'password' === input.type ? 'new-password' : 'off');
                });
            },
        },
    },

    props: {
        extraConfig: {
            type: Object,
            required: true,
        },
        extraConfigErrors: {
            type: Object,
            required: false,
            default: () => ({}),
        },
    },

    data() {
        return {
            // Purely a local display toggle — which styling values are actually set lives in
            // extraConfig alone, this never gets saved. Starts expanded when the profile already
            // has custom styling (editing an existing profile), collapsed otherwise (new profile).
            showCustomStyling: this.hasCustomStyling(),
        };
    },

    validateExtraConfig(extraConfig) {
        const errors   = {};
        const filled   = (field) => '' !== (extraConfig[field] || '').trim();
        const required = () => new ShopwareError({
            code: Shopware.Service('entityValidationService').constructor.ERROR_CODE_REQUIRED,
        });

        // A half-filled scheme block would hand the SDK an incomplete configuration.
        CTP_SCHEMES.filter((fields) => fields.some(filled)).forEach((fields) => {
            fields.filter((field) => !filled(field)).forEach((field) => {
                errors[field] = required();
            });
        });

        if (CTP_SCHEMES.flat().some(filled) && !filled('merchantPresentationName')) {
            errors.merchantPresentationName = required();
        }

        return errors;
    },

    computed: {
        allowedCardSchemeOptions() {
            const schemes = ['visa', 'mastercard', 'amex', 'diners', 'discover', 'jcb', 'maestro', 'unionpay'];

            return schemes.map((scheme) => ({
                value: scheme,
                label: this.$t('payone-commerce-platform.card-extra-config.card-scheme.' + scheme),
            }));
        },
    },

    methods: {
        hasCustomStyling() {
            const hasStringValue = STYLING_STRING_FIELDS.some((field) => '' !== (this.extraConfig[field] || ''));

            return hasStringValue
                || true === this.extraConfig.useCustomValidationIcons
                || true === this.extraConfig.showCardBrandIcons;
        },
    },
});
