import template from './template.html.twig';
import './style.scss';
import './tabs/base';
import './tabs/log';

const { Component } = Shopware;

Component.register('payone-payment-profile-detail', {
    template,

    metaInfo() {
        return {
            title: this.$createTitle(this.identifier)
        };
    },

    data() {
        return {
            isLoading: false,
        };
    },

    computed: {
        profileId() {
            return this.$route.params.id ?? null;
        },

        smartBarTitle() {
            return this.profileId
                ? this.$t('payone-commerce-platform.payment-profile.detail.title')
                : this.$t('payone-commerce-platform.payment-profile.detail.newTitle');
        },
    },

    methods: {
        onCancel() {
            this.$router.push({ name: 'payone.payment_profile.list' });
        },
    },
});
