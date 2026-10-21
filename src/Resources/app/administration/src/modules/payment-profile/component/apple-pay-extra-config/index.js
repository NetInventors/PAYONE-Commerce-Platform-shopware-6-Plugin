import template from './template.html.twig';
import './style.scss';

const { Component }     = Shopware;
const { ShopwareError } = Shopware.Classes;

const MAX_DOMAIN_ASSOCIATION_LENGTH = 65536;

Component.register('payone-commerce-platform-apple-pay-extra-config', {
    template,

    directives: {
        // Chrome otherwise fills a saved admin login into the key path and passphrase, and saving would store it.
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

    validateExtraConfig(extraConfig) {
        const errors = {};

        if (!Shopware.Service('validationService').required(extraConfig.merchantIdentifier)) {
            errors.merchantIdentifier = new ShopwareError({
                code: Shopware.Service('entityValidationService').constructor.ERROR_CODE_REQUIRED,
            });
        }

        // Mirrors ApplePayDomainAssociation: the file is served verbatim, so only printable ASCII is accepted.
        const association = extraConfig.domainAssociation ?? '';

        if (association.trim() !== '' && (association.length > MAX_DOMAIN_ASSOCIATION_LENGTH || /[^\x20-\x7e\t\r\n]/.test(association))) {
            errors.domainAssociation = new ShopwareError({
                code: 'PCP_INVALID_DOMAIN_ASSOCIATION',
                detail: Shopware.Snippet.tc('payone-commerce-platform.apple-pay-extra-config.errorDomainAssociation'),
            });
        }

        return errors;
    },

    computed: {
        domainAssociationUrl() {
            const domain = (this.extraConfig.domainName || '').trim() || window.location.host;

            return `https://${domain}/.well-known/apple-developer-merchantid-domain-association`;
        },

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

    methods: {
        async onDomainAssociationFile(event) {
            const [file] = event.target.files;
            event.target.value = '';

            if (file) {
                this.extraConfig.domainAssociation = await file.text();
            }
        },
    },
});
