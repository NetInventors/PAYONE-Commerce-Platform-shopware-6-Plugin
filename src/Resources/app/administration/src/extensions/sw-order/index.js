import template from './template.html.twig';
import tabTemplate from './tab.html.twig';
import './style.scss';

const { Criteria } = Shopware.Data;

const PAYMENT_METHOD_SNIPPETS = {
    pcp_paypal_v2: 'pcpAdmin.paymentMethods.paypal',
    pcp_google_pay: 'pcpAdmin.paymentMethods.googlePay',
    pcp_apple_pay: 'pcpAdmin.paymentMethods.applePay',
    pcp_debit: 'pcpAdmin.paymentMethods.debit',
    pcp_secured_direct_debit: 'pcpAdmin.paymentMethods.securedDirectDebit',
    pcp_secured_invoice: 'pcpAdmin.paymentMethods.securedInvoice',
    pcp_invoice: 'pcpAdmin.paymentMethods.invoice',
    pcp_card: 'pcpAdmin.paymentMethods.card',
    pcp_wero: 'pcpAdmin.paymentMethods.wero',
};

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
    inject: ['PcpPaymentService', 'repositoryFactory', 'acl'],
    mixins: [Shopware.Mixin.getByName('notification')],

    data() {
        return {
            transactions: [],
            logs: [],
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

    computed: {
        logRepository() {
            return this.repositoryFactory.create('payone_commerce_platform_log');
        },

        apiLogs() {
            return this.logs.filter((log) => ['api_request', 'aftersales'].includes(log.type));
        },

        statusLogs() {
            return this.logs.filter((log) => ['webhook', 'status_sync'].includes(log.type));
        },

        hasOperations() {
            return this.transactions.some((transaction) => (
                transaction.operations.length > 0 || transaction.automaticOperations.length > 0
            ));
        },

        operationRows() {
            return this.transactions.flatMap((transaction) => [
                ...transaction.operations.map((operation) => ({
                    ...operation,
                    id: `manual-${operation.id}`,
                    source: 'manual',
                    transactionMethod: transaction.method,
                })),
                ...transaction.automaticOperations.map((operation) => ({
                    ...operation,
                    id: `automatic-${operation.id}`,
                    source: 'automatic',
                    transactionMethod: transaction.method,
                })),
            ]);
        },

        apiLogColumns() {
            return [
                {
                    property: 'message',
                    label: this.$t('pcpAdmin.logs.message'),
                    primary: true,
                    multiLine: true,
                },
                {
                    property: 'type',
                    label: this.$t('pcpAdmin.logs.type'),
                    width: '150px',
                },
                {
                    property: 'environment',
                    label: this.$t('pcpAdmin.environment'),
                    width: '120px',
                },
                {
                    property: 'createdAt',
                    label: this.$t('pcpAdmin.logs.date'),
                    width: '180px',
                },
            ];
        },

        statusLogColumns() {
            return [
                {
                    property: 'message',
                    label: this.$t('pcpAdmin.logs.message'),
                    primary: true,
                    multiLine: true,
                },
                {
                    property: 'type',
                    label: this.$t('pcpAdmin.logs.type'),
                    width: '150px',
                },
                {
                    property: 'createdAt',
                    label: this.$t('pcpAdmin.logs.date'),
                    width: '180px',
                },
            ];
        },

        operationColumns() {
            return [
                {
                    property: 'transactionMethod',
                    label: this.$t('pcpAdmin.paymentMethod'),
                },
                {
                    property: 'operation',
                    label: this.$t('pcpAdmin.operations.operation'),
                },
                {
                    property: 'source',
                    label: this.$t('pcpAdmin.operations.source'),
                    width: '140px',
                },
                {
                    property: 'state',
                    label: this.$t('pcpAdmin.status'),
                    width: '140px',
                },
                {
                    property: 'created_at',
                    label: this.$t('pcpAdmin.logs.date'),
                    width: '180px',
                },
            ];
        },

        refundAmountValid() {
            if (!this.selected || this.selected.flow !== 'execution' || this.action !== 'refund') {
                return true;
            }
            const cents = this.refundCents();

            return cents > 0 && cents <= this.refundableAmount(this.selected);
        },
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

                try {
                    this.logs = await this.loadLogs();
                } catch {
                    this.logs = [];
                }
            } catch {
                this.createNotificationError({ message: this.$t('pcpAdmin.loadFailed') });
            } finally {
                this.loading = false;
            }
        },

        loadLogs() {
            const criteria = new Criteria(1, 50);
            criteria.addFilter(Criteria.equals('orderId', this.$route.params.id));
            criteria.addSorting(Criteria.sort('createdAt', 'DESC'));

            return this.logRepository.search(criteria, Shopware.Context.api);
        },

        async refresh(transaction) {
            this.loading = true;

            try {
                await this.PcpPaymentService.refresh(transaction.transactionId);
                await this.load();
            } catch {
                this.createNotificationError({ message: this.$t('pcpAdmin.refreshFailed') });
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
            // Left empty on purpose: a prefilled full amount is refunded by a single click.
            this.refundAmount = null;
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

        refundableItems(transaction) {
            const refunded = transaction.refundedQuantities || {};

            return (transaction.snapshot.items || [])
                .filter((item) => item.type !== 'DISCOUNT')
                .map((item) => ({ ...item, remaining: item.quantity - (refunded[item.id] || 0) }))
                .filter((item) => item.remaining > 0);
        },

        refundableAmount(transaction) {
            return Math.max(0, transaction.snapshot.amounts?.collected || 0);
        },

        refundQuantity(item, value) {
            this.items[item.id] = Number(value);
            this.refundAmount = this.suggestedRefund(this.selected) / 100;
        },

        /**
         * Sum of the selected items, each reduced by its proportional share of the cart discounts,
         * so that refunding every item refunds exactly what was paid.
         */
        suggestedRefund(transaction) {
            const lines = transaction.snapshot.items || [];
            const total = (discount) => lines
                .filter((item) => (item.type === 'DISCOUNT') === discount)
                .reduce((sum, item) => sum + item.unitPrice * item.quantity, 0);
            const gross = total(false);
            const factor = gross > 0 ? (gross - total(true)) / gross : 1;
            const selected = lines.reduce(
                (sum, item) => sum + item.unitPrice * (this.items[item.id] || 0),
                0,
            );

            return Math.min(Math.round(selected * factor), this.refundableAmount(transaction));
        },

        refundCents() {
            return Math.round(Number(this.refundAmount || 0) * 100);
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

        paymentMethodLabel(technicalName) {
            const snippet = PAYMENT_METHOD_SNIPPETS[technicalName];

            return snippet ? this.$t(snippet) : technicalName;
        },

        environmentLabel(environment) {
            return this.$t(`pcpAdmin.environments.${environment}`);
        },

        flowLabel(flow) {
            return this.$t(`pcpAdmin.flows.${flow}`);
        },

        stateLabel(state) {
            return state ? state.toUpperCase() : '–';
        },

        logTypeLabel(type) {
            return this.$t(`pcpAdmin.logTypes.${type}`);
        },

        operationSourceLabel(source) {
            return this.$t(`pcpAdmin.operations.sources.${source}`);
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
                payload.refundAmount = this.refundCents();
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
            } catch (error) {
                const status = error?.response?.status;

                if (status === 400) {
                    this.createNotificationError({ message: this.$t('pcpAdmin.operationInvalid') });
                } else if (status === 422) {
                    // The rejected operation is final; a retry is a new operation.
                    this.operationId = crypto.randomUUID().replaceAll('-', '');
                    this.createNotificationError({ message: this.$t('pcpAdmin.operationRejected') });
                } else {
                    // Keep the same operation ID on retry; ambiguous requests must never be charged twice.
                    this.createNotificationError({ message: this.$t('pcpAdmin.operationUnresolved') });
                }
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
