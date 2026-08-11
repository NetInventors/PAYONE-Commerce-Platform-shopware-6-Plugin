import template from './template.html.twig';
import './style.scss';

const STORAGE_KEY = 'payone-commerce-platform.sidebar-collapsed';

Shopware.Component.register('payone-commerce-platform-sidebar-menu', {
    template,

    data() {
        return {
            isCollapsed: localStorage.getItem(STORAGE_KEY) === 'true',
        };
    },

    computed: {
        navigationItems() {
            return [
                {
                    id: 'profiles',
                    label: this.$t('payone-commerce-platform.sidebar-menu.profiles'),
                    icon: 'regular-credit-card',
                    route: 'payone.payment_profile.list',
                    activeRoutes: [
                        'payone.payment_profile.detail',
                        'payone.payment_profile.detail.base',
                        'payone.payment_profile.detail.statusMapping',
                        'payone.payment_profile.detail.log',
                        'payone.payment_profile.create',
                        'payone.payment_profile.create.base',
                        'payone.payment_profile.create.statusMapping',
                        'payone.payment_profile.create.log',
                    ],
                },
                {
                    id: 'logs',
                    label: this.$t('payone-commerce-platform.sidebar-menu.logs'),
                    icon: 'regular-file-text',
                    route: 'payone.commerce_platform_log.list',
                    activeRoutes: [
                        'payone.commerce_platform_log.detail',
                    ],
                },
            ];
        },

        toggleTitle() {
            return this.isCollapsed
                ? this.$t('payone-commerce-platform.sidebar-menu.expand')
                : this.$t('payone-commerce-platform.sidebar-menu.collapse');
        },

        toggleIcon() {
            return this.isCollapsed ? 'regular-double-chevron-right-xs' : 'regular-double-chevron-left-xs';
        },
    },

    methods: {
        isItemActive(item) {
            const currentRoute = this.$route.name;

            if (currentRoute === item.route) {
                return true;
            }

            return item.activeRoutes.some(route => currentRoute === route);
        },

        toggleCollapsed() {
            this.isCollapsed = !this.isCollapsed;
            localStorage.setItem(STORAGE_KEY, String(this.isCollapsed));
        },
    },
});
