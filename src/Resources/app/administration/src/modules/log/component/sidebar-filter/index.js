import template from './template.html.twig';
import './style.scss';

const { Component, Data: { Criteria } } = Shopware;

Component.register('payone-commerce-platform-log-sidebar-filter', {
    template,

    inject: ['repositoryFactory'],

    data() {
        return {
            filterCount: 0,
            filter: {
                level: 'none',
                paymentMethods: [],
            },
        };
    },

    computed: {
        paymentMethodRepository() {
            return this.repositoryFactory.create('payment_method');
        },

        levelOptions() {
            const levels  = [100, 200, 250, 300, 400, 500, 550, 600];
            const options = [
                {
                    value: 'none',
                    label: this.$t('payone-commerce-platform.log.sidebar-filter.level.none'),
                },
            ];

            levels.forEach(level => {
                options.push({
                    value: level,
                    label: this.$t('payone-commerce-platform.log.level.' + level),
                });
            });

            return options;
        },
    },

    methods: {
        onResetFilters() {
            this.filter = {
                level: 'none',
                paymentMethods: [],
            };

            this.onUpdateFilters();
        },

        onUpdateFilters() {
            const filters = [];

            if (this.filter.level !== 'none') {
                filters.push(Criteria.equals('level', parseInt(this.filter.level)));
            }

            if (this.filter.paymentMethods.length > 0) {
                filters.push(Criteria.equalsAny('paymentMethodId', this.filter.paymentMethods));
            }

            this.$emit('change', filters);
            this.filterCount = filters.length;
        },
    },
});
