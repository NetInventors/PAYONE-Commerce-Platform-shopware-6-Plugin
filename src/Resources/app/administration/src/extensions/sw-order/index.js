import template from './template.html.twig';
import tabTemplate from './tab.html.twig';

Shopware.Component.override('sw-order-detail', {
    template,

    computed: {
        orderDetailTabs() {
            const tabs = this.$super('orderDetailTabs');

            return [
                ...tabs,
                {
                    name: 'sw.order.detail.pcp',
                    label: this.$t('pcpAdmin.title'),
                    onClick: () => this.$router.push({
                        name: 'sw.order.detail.pcp',
                        params: { id: this.$route.params.id },
                    }),
                },
            ];
        },
    },
});

Shopware.Component.register('pcp-order-tab', {
    template: tabTemplate,
    inject: ['PcpPaymentService', 'acl'],
    mixins: [Shopware.Mixin.getByName('notification')],

    data() {
        return {
            transactions: [],
            loading: false,
            selected: null,
            action: '',
            items: {},
            reason: '',
            final: false,
            refundAmount: null,
            executionFlowAccepted: false,
            operationId: null,
        };
    },

    created() {
        this.load();
    },

    methods: {
        async load() {
            this.loading = true;

            try {
                const response = await this.PcpPaymentService.detail(this.$route.params.id);
                this.transactions = response.transactions;
            } catch {
                this.createNotificationError({ message: this.$t('pcpAdmin.loadFailed') });
            } finally {
                this.loading = false;
            }
        },

        async refresh(transaction) {
            this.loading = true;

            try {
                await this.PcpPaymentService.refresh(transaction.transactionId);
                await this.load();
            } catch {
                this.createNotificationError({ message: this.$t('pcpAdmin.operationUnresolved') });
            } finally {
                this.loading = false;
            }
        },

        open(transaction, action) {
            this.selected = transaction;
            this.action = action;
            this.items = {};
            this.reason = '';
            this.final = false;
            this.executionFlowAccepted = false;
            this.refundAmount = Math.max(0, transaction.snapshot.amounts?.collected || 0);
            this.operationId = crypto.randomUUID().replaceAll('-', '');
        },

        eligible(item) {
            const eligibleState = this.action === 'refund' ? 'DELIVERED' : 'ORDERED';

            return (item.statuses || [])
                .filter((status) => status.status === eligibleState)
                .reduce((total, status) => total + (status.quantity || 0), 0);
        },

        quantity(item, value) {
            this.items[item.id] = Number(value);
        },

        hasDiscount(transaction) {
            return (transaction.snapshot.items || []).some((item) => item.type === 'DISCOUNT');
        },

        money(value, currency) {
            return new Intl.NumberFormat(
                Shopware.Context.app.systemLocale || 'de-DE',
                {
                    style: 'currency',
                    currency,
                },
            ).format(value / 100);
        },

        unresolved(transaction) {
            const unresolvedStates = ['started', 'accepted', 'unknown'];

            return (transaction.operations || []).some(
                (operation) => unresolvedStates.includes(operation.state),
            );
        },

        async execute() {
            this.loading = true;

            const items = Object.fromEntries(
                Object.entries(this.items).filter(
                    ([, value]) => Number.isInteger(value) && value > 0,
                ),
            );
            const payload = {
                operationId: this.operationId,
                items,
                final: this.final,
                reason: this.reason,
                acceptExecutionFlow: this.executionFlowAccepted,
            };

            if (this.selected.flow === 'execution' && this.action === 'refund') {
                payload.refundAmount = Number(this.refundAmount);
            }

            try {
                await this.PcpPaymentService.execute(
                    this.selected.transactionId,
                    this.action,
                    payload,
                );
                this.selected = null;
                await this.load();
                this.createNotificationSuccess({ message: this.$t('pcpAdmin.operationAccepted') });
            } catch {
                // Keep the same operation ID on retry; ambiguous requests must never be charged twice.
                this.createNotificationError({ message: this.$t('pcpAdmin.operationUnresolved') });
                await this.load();
            } finally {
                this.loading = false;
            }
        },
    },
});

Shopware.Module.register('pcp-order-integration', {
    type: 'plugin',
    name: 'pcp-order-integration',
    title: 'pcpAdmin.title',

    routeMiddleware(next, route) {
        if (route.name !== 'sw.order.detail') {
            next(route);

            return;
        }

        const routeExists = route.children.some(
            (child) => child.name === 'sw.order.detail.pcp',
        );

        if (!routeExists) {
            route.children.push({
                name: 'sw.order.detail.pcp',
                path: 'pcp',
                component: 'pcp-order-tab',
                meta: {
                    parentPath: 'sw.order.index',
                    privilege: 'order.viewer',
                },
            });
        }

        next(route);
    },
});
