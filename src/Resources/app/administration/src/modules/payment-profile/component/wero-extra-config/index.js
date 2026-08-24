import template from './template.html.twig';

const { Component } = Shopware;

Component.register('payone-commerce-platform-wero-extra-config', {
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

    computed: {
        captureTriggerOptions() {
            return [
                { value: 'shipping', label: this.$t('payone-commerce-platform.wero-extra-config.capture-trigger.shipping') },
                { value: 'delivery', label: this.$t('payone-commerce-platform.wero-extra-config.capture-trigger.delivery') },
                { value: 'availability', label: this.$t('payone-commerce-platform.wero-extra-config.capture-trigger.availability') },
                { value: 'serviceFulfillment', label: this.$t('payone-commerce-platform.wero-extra-config.capture-trigger.serviceFulfillment') },
                { value: 'other', label: this.$t('payone-commerce-platform.wero-extra-config.capture-trigger.other') },
            ];
        },
    },
});
