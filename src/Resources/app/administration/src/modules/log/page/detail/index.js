import template from './template.html.twig';
import './style.scss';

const { Component, Mixin } = Shopware;
const { Criteria }         = Shopware.Data;

Component.register('payone-commerce-platform-log-detail', {
    template,

    inject: ['repositoryFactory'],

    mixins: [
        Mixin.getByName('notification'),
    ],

    shortcuts: {
        ESCAPE: 'onCancel'
    },

    metaInfo() {
        return {
            title: this.$createTitle(this.identifier)
        };
    },

    data() {
        return {
            logEntry: null,
            isLoading: false,
        };
    },

    computed: {
        repository() {
            return this.repositoryFactory.create('payone_commerce_platform_log');
        },

        logId() {
            return this.$route.params.id;
        },

        defaultCriteria() {
            const criteria = new Criteria();

            criteria.addAssociation('paymentMethod');
            criteria.addAssociation('order');

            return criteria;
        },

        smartBarTitle() {
            if (!this.logEntry) {
                return this.$t('payone-commerce-platform.log.detail.title');
            }

            const date = Shopware.Filter.getByName('date')(
                this.logEntry.createdAt,
                { hour: '2-digit', minute: '2-digit', second: '2-digit' },
            );

            return this.$t('payone-commerce-platform.log.detail.titleWithDate', { date });
        },

        formattedContext() {
            if (!this.logEntry?.context || 0 === Object.keys(this.logEntry.context).length) {
                return null;
            }

            return JSON.stringify(this.logEntry.context, null, 2);
        },

        formattedExtra() {
            if (!this.logEntry?.extra || 0 === Object.keys(this.logEntry.extra).length) {
                return null;
            }

            return JSON.stringify(this.logEntry.extra, null, 2);
        },

        dateFilter() {
            return Shopware.Filter.getByName('date');
        },
    },

    created() {
        this.createdComponent();
    },

    methods: {
        createdComponent() {
            this.loadLogEntry();
        },

        loadLogEntry() {
            this.isLoading = true;

            this.repository.get(this.logId, Shopware.Context.api, this.defaultCriteria).then((logEntry) => {
                this.logEntry  = logEntry;
                this.isLoading = false;
            }).catch(() => {
                this.isLoading = false;
                this.createNotificationError({
                    message: this.$t('payone-commerce-platform.log.detail.loadError'),
                });
            });
        },

        getLevelVariant(level) {
            if (level >= 400) {
                return 'danger';
            }

            if (level >= 300) {
                return 'warning';
            }

            if (level >= 200) {
                return 'info';
            }

            return 'neutral';
        },

        getLevelLabel(level) {
            return this.$t('payone-commerce-platform.log.level.' + level);
        },

        getEnvironmentVariant(environment) {
            return 'live' === environment ? 'primary' : 'neutral';
        },

        getEnvironmentLabel(environment) {
            return this.$t('payone-commerce-platform.log.environment.' + environment);
        },

        onCancel() {
            this.$router.push({ name: 'payone.commerce_platform_log.list' });
        }
    },
});
