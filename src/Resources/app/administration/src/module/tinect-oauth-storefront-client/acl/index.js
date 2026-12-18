Shopware.Service('privileges').addPrivilegeMappingEntry({
    category: 'permissions',
    parent: 'settings',
    key: 'tinect_login_oauth_client',
    roles: {
        viewer: {
            privileges: [
                'tinect_login_oauth_client:read',
                'tinect_login_oauth_customer_key:read',
            ],
            dependencies: [],
        },
        editor: {
            privileges: [
                'tinect_login_oauth_client:update',
                'tinect_login_oauth_customer_key:delete',
            ],
            dependencies: ['tinect_login_oauth_client.viewer'],
        },
        creator: {
            privileges: ['tinect_login_oauth_client:create'],
            dependencies: ['tinect_login_oauth_client.editor'],
        },
        deleter: {
            privileges: ['tinect_login_oauth_client:delete'],
            dependencies: ['tinect_login_oauth_client.viewer'],
        },
    },
});
