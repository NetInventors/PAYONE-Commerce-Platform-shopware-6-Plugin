import template from './template.html.twig';
import './style.scss';

const { Component } = Shopware;
const { Criteria }  = Shopware.Data;

const STATUS_FIELDS = [
    'statusAppointed',
    'statusCapture',
    'statusPartialCapture',
    'statusPaid',
    'statusUnderpaid',
    'statusCancelation',
    'statusRefund',
    'statusPartialRefund',
    'statusDebit',
    'statusReminder',
    'statusVauthorization',
    'statusVsettlement',
    'statusTransfer',
    'statusInvoice',
    'statusFailed',
];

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
    },

    data() {
        return {
            transitionActions: [],
            pluginConfigValues: {},
            usedPaymentMethodIds: [],
            isStatusMappingExpanded: false,
        };
    },

    computed: {
        paymentMethodRepository() {
            return this.repositoryFactory.create('payment_method');
        },

        paymentProfileRepository() {
            return this.repositoryFactory.create('payone_commerce_platform_payment_profile');
        },

        stateMachineTransitionRepository() {
            return this.repositoryFactory.create('state_machine_transition');
        },

        paymentMethodCriteria() {
            const criteria = new Criteria();

            criteria.addSorting(Criteria.sort('name', 'ASC', true));

            if (this.usedPaymentMethodIds.length > 0) {
                criteria.addFilter(Criteria.not('AND', [
                    Criteria.equalsAny('id', this.usedPaymentMethodIds),
                ]));
            }

            return criteria;
        },

        authorizationMethodOptions() {
            return [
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

        statusMappingOptions() {
            return [
                {
                    value: 'inherit',
                    label: this.$t('payone-commerce-platform.payment-profile.detail.base.statusInherit'),
                },
                ...this.transitionActions.map((action) => ({
                    value: action.value,
                    label: this.getTransitionActionLabel(action.value),
                })),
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
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.loadTransitionActions();
            this.loadPluginConfigValues();
            this.loadUsedPaymentMethodIds();
        },

        loadTransitionActions() {
            const criteria = new Criteria(1, 500);

            criteria.addAssociation('stateMachine');
            criteria.addFilter(Criteria.equals('stateMachine.technicalName', 'order_transaction.state'));

            // addGroupField() alone does not reliably dedupe here — this state machine has multiple
            // from/to transition rows sharing the same actionName (e.g. "reopen" exists for both
            // cancelled->open and unconfirmed->open), and grouping through the generic admin search
            // endpoint doesn't collapse them the way PHP-side FieldGrouping does in a real repository
            // call (confirmed against PayonePayment's old controller, which grouped server-side).
            // Deduping on the client side is correct regardless of that difference.
            this.stateMachineTransitionRepository.search(criteria, Shopware.Context.api).then((transitions) => {
                const uniqueActionNames = [...new Set(transitions.map((transition) => transition.actionName))];

                this.transitionActions = uniqueActionNames.map((actionName) => ({
                    value: actionName,
                }));
            });
        },

        loadPluginConfigValues() {
            Shopware.Service('systemConfigApiService').getValues(CONFIG_DOMAIN, null).then((values) => {
                this.pluginConfigValues = values;
            });
        },

        loadUsedPaymentMethodIds() {
            this.paymentProfileRepository.search(new Criteria(1, 500), Shopware.Context.api).then((profiles) => {
                this.usedPaymentMethodIds = profiles
                    .filter((existingProfile) => existingProfile.id !== this.profile.id)
                    .map((existingProfile) => existingProfile.paymentMethodId);
            });
        },

        onPaymentMethodChange(paymentMethodId) {
            this.profile.paymentMethodId = paymentMethodId;

            if (!paymentMethodId) {
                this.profile.technicalName = '';

                return;
            }

            this.paymentMethodRepository.get(paymentMethodId, Shopware.Context.api).then((paymentMethod) => {
                this.profile.technicalName = paymentMethod.handlerIdentifier;
            });
        },

        statusFieldLabel(field) {
            const suffix = field.replace('status', '');

            return this.$t(`payone-commerce-platform.payment-profile.detail.base.status.${suffix.charAt(0).toLowerCase()}${suffix.slice(1)}`);
        },

        toggleStatusMapping() {
            this.isStatusMappingExpanded = !this.isStatusMappingExpanded;
        },

        getTransitionActionLabel(actionName) {
            const snippetKey = `payone-commerce-platform.state-machine-action.${actionName}`;
            const translated = this.$t(snippetKey);

            if (translated !== snippetKey) {
                return translated;
            }

            return actionName
                .split('_')
                .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
                .join(' ');
        },
    },

    STATUS_FIELDS,
});
