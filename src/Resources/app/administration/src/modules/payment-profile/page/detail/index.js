import template from './template.html.twig';
import './style.scss';
import './tabs/base';
import './tabs/log';

const { Component, Mixin } = Shopware;
const { Criteria }         = Shopware.Data;

const INHERITED_STATUS_FIELDS = [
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

Component.register('payone-payment-profile-detail', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('notification'),
    ],

    shortcuts: {
        'SYSTEMKEY+S': 'onClickSave',
        ESCAPE: 'onCancel',
    },

    metaInfo() {
        return {
            title: this.$createTitle(this.identifier)
        };
    },

    data() {
        return {
            profile: null,
            isLoading: false,
            isSaving: false,
            processSuccess: false,
        };
    },

    computed: {
        repository() {
            return this.repositoryFactory.create('payone_commerce_platform_payment_profile');
        },

        profileId() {
            return this.$route.params.id;
        },

        isCreateMode() {
            return this.$route.name?.includes('payone.payment_profile.create') ?? false;
        },

        defaultCriteria() {
            const criteria = new Criteria();

            criteria.addAssociation('paymentMethod');

            return criteria;
        },

        smartBarTitle() {
            if (!this.profile) {
                return this.$t('payone-commerce-platform.payment-profile.detail.newTitle');
            }

            return this.profile.paymentMethod
                ? this.profile.paymentMethod.name
                : this.$t('payone-commerce-platform.payment-profile.detail.title');
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            if (this.isCreateMode) {
                this.profile = this.repository.create(Shopware.Context.api);
                this.profile.paymentMethodId = null;
                this.profile.technicalName = '';
                this.profile.active = true;
                this.profile.authorizationMethod = null;
                this.profile.provideNarrativeText = null;
                this.profile.merchantId = 'inherit';
                this.profile.accountId = 'inherit';
                this.profile.portalId = 'inherit';
                this.profile.portalKey = 'inherit';
                this.profile.extraConfig = null;

                INHERITED_STATUS_FIELDS.forEach((field) => {
                    this.profile[field] = 'inherit';
                });
            } else {
                this.loadProfile();
            }
        },

        loadProfile() {
            this.isLoading = true;

            this.repository.get(this.profileId, Shopware.Context.api, this.defaultCriteria).then((entity) => {
                this.profile   = entity;
                this.isLoading = false;
            }).catch(() => {
                this.isLoading = false;
                this.createNotificationError({
                    message: this.$t('payone-commerce-platform.payment-profile.detail.loadError'),
                });
            });
        },

        async onClickSave() {
            if (!this.profile.paymentMethodId) {
                this.createNotificationError({
                    message: this.$t('payone-commerce-platform.payment-profile.detail.messageSaveValidation'),
                });

                return;
            }

            this.isSaving = true;

            try {
                await this.repository.save(this.profile, Shopware.Context.api);

                this.processSuccess = true;
                this.isSaving        = false;

                this.createNotificationSuccess({
                    message: this.$t('payone-commerce-platform.payment-profile.detail.messageSaveSuccess'),
                });

                if (!this.isCreateMode) {
                    this.loadProfile();
                }
            } catch (exception) {
                this.isSaving = false;
                this.createNotificationError({
                    message: exception.message || this.$t('payone-commerce-platform.payment-profile.detail.messageSaveError'),
                });
            }
        },

        saveFinish() {
            this.processSuccess = false;

            if (this.isCreateMode) {
                this.$router.push({
                    name:   'payone.payment_profile.detail',
                    params: { id: this.profile.id },
                });
            }
        },

        onCancel() {
            this.$router.push({ name: 'payone.payment_profile.list' });
        },
    },
});
