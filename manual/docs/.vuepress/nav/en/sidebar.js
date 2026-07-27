module.exports = {
    label: 'English',
    selectText: 'Language',
    ariaLabel: 'Select language',
    nav: require('./main'),
    sidebar: [
        {
            title: 'Installation',
            path: '/en/installation/',
            collapsable: false,
            sidebarDepth: 1,
            children: [],
        }, {
            title: 'Update',
            path: '/en/update/',
            collapsable: false,
            sidebarDepth: 1,
            children: [],
        }, {
            title: 'Configuration',
            path: '/en/configuration/',
            collapsable: false,
            sidebarDepth: 1,
            children: [],
        }, {
            title: 'FAQ',
            path: '/en/faq/',
            collapsable: true,
            sidebarDepth: 1,
            children: [],
        },
    ],
};
