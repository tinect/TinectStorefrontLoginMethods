import TinectLogin2faService from './tinect-2fa-customer.service';
import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';
import frFR from './snippet/fr-FR.json';
import nlNL from './snippet/nl-NL.json';
import plPL from './snippet/pl-PL.json';

// Widgets for the optional FroshAdminDashboard plugin
import './dashboard';

Shopware.Application.addServiceProvider(
    'tinectLogin2faService',
    (container) => {
        const initContainer = Shopware.Application.getContainer('init');

        return new TinectLogin2faService(
            initContainer.httpClient,
            container.loginService
        );
    }
);

if (Shopware.Component.getComponentRegistry().has('sw-customer-base-info')) {
    Shopware.Component.override(
        'sw-customer-base-info',
        () => import('./override/sw-customer/component/sw-customer-base-info')
    );
}

Shopware.Locale.extend('de-DE', deDE);
Shopware.Locale.extend('en-GB', enGB);
Shopware.Locale.extend('fr-FR', frFR);
Shopware.Locale.extend('nl-NL', nlNL);
Shopware.Locale.extend('pl-PL', plPL);
