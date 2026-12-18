# Customer login for Shopware 6: passkeys, social login & 2FA

One plugin for the customer login in the Shopware 6 storefront:

- **Passkeys** (WebAuthn / FIDO2) — fingerprint, face recognition or device PIN instead of a password
- **Social login** (OAuth2 / OpenID Connect) — GitHub, Microsoft Entra ID, Google or any OIDC provider
- **Two-factor authentication** for customers — authenticator app or code by e-mail

The plugin is compatible with Shopware 6.7.10 and higher.

It replaces the plugins [Passkeys](https://github.com/tinect/TinectPasskeys),
[OAuth2/OIDC Storefront Login](https://github.com/tinect/TinectOAuth2StorefrontLogin) and the customer part of
[Two Factor Authentication](https://github.com/tinect/shopware6-two-factor-auth). See
[Switching from the single plugins](#-switching-from-the-single-plugins).

## 🔑 Passkeys
### Features
- Passkey login on the storefront login page
- Passkey suggestions directly in the e-mail field (conditional UI), if the login field uses `autocomplete="username webauthn"`
- Manage passkeys on an own account page (`/account/passkeys`, linked in the account menu and the profile): add (requires the current password), list with last usage, remove (with confirmation),
  up to 20 passkeys per customer
- Customers with at least one passkey can disable the password login for their account (storefront and Store API);
  disabling and enabling it has to be confirmed with one of their passkeys. While it is disabled, adding and removing
  passkeys has to be confirmed with an existing passkey instead of the password and the e-mail address can not be changed
  (otherwise e-mail change + "Forgot password" would bypass it)
- Security notices by e-mail via the flow builder, each with its own flow event, flow and mail template type:
  - a passkey was added (`tinect_login.passkey.added`), with the time, the browser and operating system and the
    shortened IP address (IPv4 without the last octet, IPv6 as /48 prefix). IP address and device are not stored in the
    event log. Mention this security notice in your privacy policy.
  - the password login was disabled (`tinect_login.password_login.disabled`)
  - the password login was enabled again (`tinect_login.password_login.enabled`), with the reason
    `customer`, `recovery`, `lastPasskeyRemoved` or `administration`
- Administration: list and remove passkeys of a customer in the customer detail page, enable the password login again
- Dashboard widgets for [Frosh Admin Dashboard](https://github.com/FriendsOfShopware/FroshAdminDashboard) (optional,
  group "Passkeys", requires the `customer.viewer` privilege), each filterable by sales channel:
  - Passkey usage: customers with passkeys and their share of all customers who can log in (active, no guests, double
    opt-in confirmed), number of passkeys, customers who used a passkey in the last 30 days and customers with disabled
    password login
  - Added passkeys: chart of added passkeys per day for the last 7 to 360 days
  - Recently added passkeys: the latest passkeys with their customers
- `/.well-known/passkey-endpoints` for password managers
- User verification is always required, challenges are single-use and expire after 5 minutes
- Login rate limited via the Shopware `login` rate limiter


### Good to know
- Passkeys are bound to the exact host they were created on, e.g. a passkey created on `www.example.com` does not work on
  `example.com`. If your sales channels use several domains, customers need a passkey per domain.
- Behind a TLS terminating proxy or load balancer, configure `TRUSTED_PROXIES`, so Shopware sees the `https` origin.
  Otherwise the passkey verification fails.
- Passkeys are removed together with the customer account.
- A disabled password login answers like wrong credentials, so it does not reveal that the account exists. It is
  enabled again automatically when the customer resets the password via "Forgot password" or removes the last passkey.
  So a disabled password login protects against a stolen password, but not against access to the customer's mailbox.
- The password login can only be disabled for the storefront and Store API login routes. There is no passkey login
  via the Store API yet, so customers with a disabled password login can not log in to headless frontends or apps.
- Deactivating or uninstalling the plugin enables the password login again for all customers, without notifying them.
  The setting is kept (on uninstall only when keeping the user data) and applies again once the plugin is activated.


## 🌐 Social login

_Moves over from TinectOAuth2StorefrontLogin._

## 🛡️ Two-factor authentication

_Moves over from shopware6-two-factor-auth (customer part). The 2FA for administration users stays in that plugin._

## 🔄 Switching from the single plugins

The plugin never changes or deletes data of the single plugins. It has its own tables, mail templates and flow events
and copies the data of the single plugins once, when it is activated.

1. Deactivate the single plugins (Passkeys, OAuth2/OIDC Storefront Login). Update Two Factor Authentication to 9.0 or
   higher; it only protects administration users from then on.
2. Install and activate this plugin. It can not be activated while one of the single plugins is still active.
3. Check the login methods, then uninstall the single plugins.

Customized mail templates and flows of the single plugins are copied as well. The flow events have new names
(`tinect_login.*`), so flows of the single plugins do not send a mail twice.

## 🚀 How to install
### Composer install (recommended)
```
composer require tinect/storefront-login-methods
bin/console plugin:refresh
bin/console plugin:install --activate TinectStorefrontLoginMethods
```
#### Plugin update (composer)
```
composer update tinect/storefront-login-methods
bin/console plugin:update TinectStorefrontLoginMethods
```

### .zip install
1. Download the latest TinectStorefrontLoginMethods.zip from the [latest release](https://github.com/tinect/TinectStorefrontLoginMethods/releases/latest).
2. Upload the zip in the Shopware Administration
3. Install & Activate the plugin

#### Plugin update (zip)
1. Download the latest TinectStorefrontLoginMethods.zip from the [latest release](https://github.com/tinect/TinectStorefrontLoginMethods/releases/latest).
2. Upload the zip in the Shopware Administration
3. Update the plugin

## 👷‍ Contribution
Please help with code, love, shares, feedback and bug reporting.

## ⚖️ License
This plugin is licensed under the MIT licence. The two-factor authentication is based on
[runelaenen/shopware6-two-factor-auth](https://github.com/runelaenen/shopware6-two-factor-auth).
