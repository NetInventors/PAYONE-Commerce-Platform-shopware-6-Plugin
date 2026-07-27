module.exports = {
    label: 'Deutsch',
    selectText: 'Sprache',
    ariaLabel: 'Wähle eine Sprache',
    nav: require('./main'),
    sidebar: [
        {
            title: 'Installation',
            path: '/de/installation/',
            collapsable: false,
            sidebarDepth: 1,
            children: [],
        }, {
            title: 'Update',
            path: '/de/update/',
            collapsable: false,
            sidebarDepth: 1,
            children: [],
        }, {
            title: 'Konfiguration',
            path: '/de/configuration/',
            collapsable: false,
            sidebarDepth: 1,
            children: [],
        }, {
            title: 'FAQ',
            path: '/de/faq/',
            collapsable: true,
            sidebarDepth: 1,
            children: [],
        },
    ],
};
