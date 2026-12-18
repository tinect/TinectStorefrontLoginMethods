import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';
import TinectPasskeyApiService from './service/tinect-passkey-api.service';
// Widgets for the optional FroshAdminDashboard plugin
import './dashboard';

import './module/tinect-oauth-storefront-client';
import './module/tinect-oauth-customer-detail';
import './provider/github/components/provider-settings';
import './provider/open_id_connect/components/provider-settings';
import './provider/microsoft_entra/components/provider-settings';
import './provider/google_mail/components/provider-settings';

import './two-factor';

Shopware.Application.addServiceProvider(
    'tinectPasskeyApiService',
    (container) => {
        const initContainer = Shopware.Application.getContainer('init');

        return new TinectPasskeyApiService(
            initContainer.httpClient,
            container.loginService
        );
    }
);

Shopware.Component.register(
    'tinect-passkey-customer-card',
    () => import('./component/tinect-passkey-customer-card')
);

Shopware.Component.override(
    'sw-customer-detail-base',
    () => import('./override/sw-customer-detail-base')
);

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);
