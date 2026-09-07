import template from './template.html.twig';
import './style.scss';
import { INHERITED_VALUE } from '../../../../../../constant/inherited-value';
import { CONFIG_DOMAIN, cacheKey } from '../../../../../../store/plugin-config';

const { Component } = Shopware;
const { Criteria }  = Shopware.Data;

Component.register('payone-payment-profile-detail-base', {
    template,

    inheritAttrs: false,

    inject: ['repositoryFactory'],

    props: {
        profile: {
            type: Object,
            required: true,
        },
        isLoading: {
            type: Boolean,
            required: true,
        },
        isCreateMode: {
            type: Boolean,
            required: true,
        },
        paymentProfileCombinationError: {
            type: Object,
            required: false,
            default: null,
        },
        extraConfigErrors: {
            type: Object,
            required: false,
            default: () => ({}),
        },
    },

    computed: {
        pluginConfigStore() {
            return Shopware.Store.get('payoneCommercePlatformPluginConfig');
        },

        paymentMethodRepository() {
            return this.repositoryFactory.create('payment_method');
        },

        paymentMethodCriteria() {
            const criteria = new Criteria();

            criteria.addSorting(Criteria.sort('name', 'ASC', true));
            criteria.addFilter(Criteria.contains('technicalName', 'pcp_'));

            return criteria;
        },

        authorizationMethodOptions() {
            const resolvedValue  = this.pluginConfigValue('authorizationMethod');
            const resolvedLabel  = resolvedValue
                ? this.$t(`payone-commerce-platform.authorization-method.${resolvedValue}`)
                : null;
            const inheritPreview = resolvedLabel
                ? this.$t('payone-commerce-platform.payment-profile.detail.inherit-preview.currently', { value: resolvedLabel })
                : this.$t('payone-commerce-platform.payment-profile.detail.inherit-preview.empty');

            return [
                {
                    value: INHERITED_VALUE,
                    label: `${this.$t('payone-commerce-platform.authorization-method.inherit')} (${inheritPreview})`,
                },
                {
                    value: 'preauthorization',
                    label: this.$t('payone-commerce-platform.authorization-method.preauthorization'),
                },
                {
                    value: 'authorization',
                    label: this.$t('payone-commerce-platform.authorization-method.authorization'),
                },
            ];
        },

        pluginDefault() {
            return (field) => this.pluginConfigValue(field) ?? '';
        },

        credentialValueLabel() {
            return (field) => this.pluginConfigValue(field)
                || this.$t('payone-commerce-platform.payment-profile.detail.inherit-preview.empty');
        },

        pluginConfigLink() {
            return this.$router.resolve({
                name: 'sw.extension.config',
                params: { namespace: 'PayoneCommercePlatform' },
            }).href;
        },

        merchantIdInput: {
            get() {
                return INHERITED_VALUE === this.profile.merchantId ? '' : this.profile.merchantId;
            },
            set(value) {
                this.profile.merchantId = '' === value.trim() ? INHERITED_VALUE : value;
            },
        },

        apiKeyInput: {
            get() {
                return INHERITED_VALUE === this.profile.apiKey ? '' : this.profile.apiKey;
            },
            set(value) {
                this.profile.apiKey = '' === value.trim() ? INHERITED_VALUE : value;
            },
        },

        apiSecretInput: {
            get() {
                return INHERITED_VALUE === this.profile.apiSecret ? '' : this.profile.apiSecret;
            },
            set(value) {
                this.profile.apiSecret = '' === value.trim() ? INHERITED_VALUE : value;
            },
        },

        testApiKeyInput: {
            get() {
                return INHERITED_VALUE === this.profile.testApiKey ? '' : this.profile.testApiKey;
            },
            set(value) {
                this.profile.testApiKey = '' === value.trim() ? INHERITED_VALUE : value;
            },
        },

        testApiSecretInput: {
            get() {
                return INHERITED_VALUE === this.profile.testApiSecret ? '' : this.profile.testApiSecret;
            },
            set(value) {
                this.profile.testApiSecret = '' === value.trim() ? INHERITED_VALUE : value;
            },
        },

        extraConfigComponentName() {
            if (!this.profile.technicalName) {
                return null;
            }

            const componentName = this.resolveExtraConfigComponentName(this.profile.technicalName);

            return Shopware.Component.getComponentRegistry().has(componentName) ? componentName : null;
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            if (!this.profile.extraConfig) {
                this.profile.extraConfig = {};
            }
        },

        onPaymentMethodChange(paymentMethodId) {
            this.profile.paymentMethodId = paymentMethodId;

            if (!paymentMethodId) {
                this.profile.technicalName = '';

                return;
            }

            this.paymentMethodRepository.get(paymentMethodId, Shopware.Context.api).then((paymentMethod) => {
                this.profile.technicalName = paymentMethod.technicalName;
            });
        },

        onSalesChannelChange(salesChannelId) {
            this.profile.salesChannelId = salesChannelId;
        },

        resolveExtraConfigComponentName(technicalName) {
            const suffix = technicalName.replace(/^pcp_/, '').replace(/_/g, '-');

            return `payone-commerce-platform-${suffix}-extra-config`;
        },

        pluginConfigValue(field) {
            const values = this.pluginConfigStore.values[cacheKey(this.profile.salesChannelId)];

            return values?.[`${CONFIG_DOMAIN}.${field}`] ?? null;
        },

        effectiveCredential(field) {
            return INHERITED_VALUE === this.profile[field] ? (this.pluginConfigValue(field) ?? '') : this.profile[field];
        },
    },
});
