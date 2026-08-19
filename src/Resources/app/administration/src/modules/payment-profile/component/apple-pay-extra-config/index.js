import template from './template.html.twig';

const { Component }     = Shopware;
const { ShopwareError } = Shopware.Classes;

Component.register('payone-commerce-platform-apple-pay-extra-config', {
    template,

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

    validateExtraConfig(extraConfig) {
        if (Shopware.Service('validationService').required(extraConfig.merchantIdentifier)) {
            return {};
        }

        return {
            merchantIdentifier: new ShopwareError({
                code: Shopware.Service('entityValidationService').constructor.ERROR_CODE_REQUIRED,
            }),
        };
    },

    computed: {
        integrationTypeOptions() {
            return [
                { value: 'MERCHANT_CERTIFICATE', label: this.$t('payone-commerce-platform.apple-pay-extra-config.integration-type.merchantCertificate') },
                { value: 'MASS_ENABLEMENT', label: this.$t('payone-commerce-platform.apple-pay-extra-config.integration-type.massEnablement') },
            ];
        },

        supportedNetworkOptions() {
            return [
                { value: 'visa', label: this.$t('payone-commerce-platform.apple-pay-extra-config.supported-network.visa') },
                { value: 'masterCard', label: this.$t('payone-commerce-platform.apple-pay-extra-config.supported-network.masterCard') },
                { value: 'amex', label: this.$t('payone-commerce-platform.apple-pay-extra-config.supported-network.amex') },
                { value: 'girocard', label: this.$t('payone-commerce-platform.apple-pay-extra-config.supported-network.girocard') },
                { value: 'discover', label: this.$t('payone-commerce-platform.apple-pay-extra-config.supported-network.discover') },
                { value: 'jcb', label: this.$t('payone-commerce-platform.apple-pay-extra-config.supported-network.jcb') },
            ];
        },
    },
});
