import template from './template.html.twig';

const { Component, Mixin } = Shopware;

Component.register('payone-commerce-platform-test-connection-button', {
    template,

    inject: ['PayoneCommercePlatformTestConnectionService'],

    mixins: [
        Mixin.getByName('notification'),
    ],

    props: {
        merchantId: {
            type: String,
            required: false,
            default: '',
        },
        apiKey: {
            type: String,
            required: false,
            default: '',
        },
        apiSecret: {
            type: String,
            required: false,
            default: '',
        },
        paymentMethodId: {
            type: String,
            required: false,
            default: null,
        },
        salesChannelId: {
            type: String,
            required: false,
            default: null,
        },
    },

    data() {
        return {
            isTesting: false,
        };
    },

    methods: {
        async onClick() {
            this.isTesting = true;

            try {
                const result = await this.PayoneCommercePlatformTestConnectionService.testConnection({
                    merchantId: this.merchantId,
                    apiKey: this.apiKey,
                    apiSecret: this.apiSecret,
                    paymentMethodId: this.paymentMethodId,
                    salesChannelId: this.salesChannelId,
                });

                if (result.success) {
                    this.createNotificationSuccess({
                        message: this.$t('payone-commerce-platform.payment-profile.test-connection.messageSuccess'),
                    });
                } else {
                    this.createNotificationError({
                        message: result.message
                            || this.$t('payone-commerce-platform.payment-profile.test-connection.messageError'),
                    });
                }

                this.$emit('tested', result);
            } catch {
                this.createNotificationError({
                    message: this.$t('payone-commerce-platform.payment-profile.test-connection.messageError'),
                });
            } finally {
                this.isTesting = false;
            }
        },
    },
});
