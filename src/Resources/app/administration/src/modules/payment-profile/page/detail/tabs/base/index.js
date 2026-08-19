import template from './template.html.twig';
import './style.scss';

const { Component } = Shopware;
const { Criteria }  = Shopware.Data;

const CONFIG_DOMAIN = 'PayoneCommercePlatform.config';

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

    data() {
        return {
            pluginConfigValues: {},
        };
    },

    computed: {
        paymentMethodRepository() {
            return this.repositoryFactory.create('payment_method');
        },

        paymentMethodCriteria() {
            const criteria = new Criteria();

            criteria.addSorting(Criteria.sort('name', 'ASC', true));

            return criteria;
        },

        authorizationMethodOptions() {
            return [
                {
                    value: 'inherit',
                    label: this.$t('payone-commerce-platform.authorization-method.inherit'),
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
            return (field) => this.pluginConfigValues[`${CONFIG_DOMAIN}.${field}`] ?? '';
        },

        merchantIdInput: {
            get() {
                return 'inherit' === this.profile.merchantId ? '' : this.profile.merchantId;
            },
            set(value) {
                this.profile.merchantId = '' === value.trim() ? 'inherit' : value;
            },
        },

        accountIdInput: {
            get() {
                return 'inherit' === this.profile.accountId ? '' : this.profile.accountId;
            },
            set(value) {
                this.profile.accountId = '' === value.trim() ? 'inherit' : value;
            },
        },

        portalIdInput: {
            get() {
                return 'inherit' === this.profile.portalId ? '' : this.profile.portalId;
            },
            set(value) {
                this.profile.portalId = '' === value.trim() ? 'inherit' : value;
            },
        },

        portalKeyInput: {
            get() {
                return 'inherit' === this.profile.portalKey ? '' : this.profile.portalKey;
            },
            set(value) {
                this.profile.portalKey = '' === value.trim() ? 'inherit' : value;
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
            this.loadPluginConfigValues();

            if (!this.profile.extraConfig) {
                this.profile.extraConfig = {};
            }
        },

        loadPluginConfigValues() {
            Shopware.Service('systemConfigApiService').getValues(CONFIG_DOMAIN, null).then((values) => {
                this.pluginConfigValues = values;
            });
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
    },
});
