import template from './template.html.twig';
import './style.scss';

const { Component } = Shopware;

Component.register('payone-payment-profile-list', {
    template,

    metaInfo() {
        return {
            title: this.$createTitle(this.identifier)
        };
    },

    data() {
        return {
            items: [],
            total: 0,
            isLoading: false,
        };
    },

    computed: {
        columns() {
            return [
                {
                    property: 'createdAt',
                    label: this.$t('payone-commerce-platform.payment-profile.list.column.createdAt'),
                    allowResize: true,
                },
            ];
        },
    },

    methods: {
        onClickCreate() {
            this.$router.push({ name: 'payone.payment_profile.create' });
        },
    },
});
