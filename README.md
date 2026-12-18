# Customer login for Shopware 6: passkeys, social login & 2FA

One plugin for the customer login in the Shopware 6 storefront:

- **Passkeys** (WebAuthn / FIDO2) — fingerprint, face recognition or device PIN instead of a password
- **Social login** (OAuth2 / OpenID Connect) — GitHub, Microsoft Entra ID, Google or any OIDC provider
- **Two-factor authentication** for customers — authenticator app or code by e-mail
- **Login with code by e-mail** — log in without password, with a one-time code sent to the customer's e-mail address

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

### Configuration

Open the Shopware Administration and navigate to **Settings → Plugins → OAuth Storefront Login**.

Create one entry per provider you want to offer:

| Field | Description |
|---|---|
| **Name** | Label shown on the login button (e.g. `GitHub`) |
| **Provider** | `GitHub`, `OpenID Connect`, `Microsoft Entra ID`, or `Google Mail` |
| **Active** | Turns the provider on or off. An inactive provider is hidden and can not be used to log in or connect, also not with an old link or a pending login. Customers can still remove an existing connection. |
| **Connect only** | When enabled the provider will not create new customer accounts — it can only be used to link an existing account from the profile page |
| **Require email verification on login** | When enabled, a key-based login only succeeds if the email address returned by the provider also matches the linked customer account. Useful for providers that always supply a verified email (e.g. Google, Microsoft), and also when the shop owner needs to retain control over which email addresses are used, ensuring customers cannot bypass email policies through OAuth login. |
| **Update email address on every login** | When enabled, the customer's email address in Shopware is updated to match the provider's email on each login. Useful when the provider (e.g. corporate SSO) is the authoritative source for email addresses. |
| **Disable password login** | When enabled, customers who have a connected account with this provider can no longer log in using their email and password — they must use this OAuth provider instead. Enabled by default. If a customer follows a password reset link, the reset form is replaced by a login button for their connected provider. |
| **Hide login button** | When enabled, the login button for this provider is not shown on the storefront login page. The provider can still be used to connect accounts from the customer profile page. |
| **Enforced email domains** | List of email domains (e.g. `company.com`, exact match, subdomains are not included) whose customers must sign in via this provider — typically the shop owner's employees. Password login, registration and password recovery in the storefront with such an address redirect straight to the provider (combine with **Hide login button** so regular customers do not see it). Store API login, registration, recovery and changing the account email to such a domain are rejected. Logins or connects via any other provider are rejected as well, and on every login via this provider the customer's password is replaced by a random one. |

#### GitHub

1. Go to GitHub → Settings → Developer settings → OAuth Apps → **New OAuth App**.
2. Set **Authorization callback URL** to `https://your-shop.example.com/account/oauth/{clientId}/callback`
   (replace `{clientId}` with the UUID shown in the admin after saving).
3. Copy **Client ID** and **Client Secret** into the plugin settings.

#### OpenID Connect

| Field | Description |
|---|---|
| **Client ID** | Your OIDC client ID |
| **Client Secret** | Your OIDC client secret |
| **Discovery Document URL** | e.g. `https://accounts.google.com/.well-known/openid-configuration` — endpoints are fetched automatically when this is set |
| **Authorization / Token / Userinfo Endpoint** | Fill only if you are not using a discovery document |
| **Scopes** | Space-separated, defaults to `openid email profile` |

The callback URL to register with your provider is `https://your-shop.example.com/account/oauth/{clientId}/callback`. For storefront domains with a path prefix, include that prefix (for example `/en/account/oauth/{clientId}/callback`). Register every callback URL used by your sales-channel domains.

### Login flow

```
Customer → "Continue with GitHub" button
    → GET /account/oauth/{clientId}          (store state + intent in session, redirect to provider)
    → provider authorization page
    → GET /account/oauth/{clientId}/callback (validate state, exchange code, resolve customer)
    → account home page
```

**Customer resolution order:**

1. Existing OAuth key mapping → login directly
   - If **Require email verification on login** is enabled: the key mapping is only accepted when the provider's email also matches the linked customer — prevents access if an OAuth key is reused by someone with a different email address
   - If **Update email address on every login** is enabled: the customer's email in Shopware is updated to the provider's email (only if different)
2. Active customer with matching e-mail → link and login (the customer gets the **Social login connected** mail, and all
   other sessions of the account end: whoever registered the address before must not stay logged in)
3. No match + registration allowed → register new customer, link, login
4. No match + `connectOnly` enabled → error, redirect to login page

### Administration

#### OAuth Clients

Manage providers under **Settings → Plugins → OAuth Storefront Login**.

The **View Connections** button opens a dedicated list of all active customer–provider connections across the shop, showing customer number, name, email, provider name, provider type, and the date the connection was established. Connections can be removed directly from this list.

#### Customer detail

Each customer's detail page shows a **Connected OAuth Providers** card listing all providers linked to that account. Connections can also be removed from there.

### Account connect / disconnect

Logged-in customers can manage connected providers on the **Account → Profile** page.
Each active provider is shown with a **Connect** or **Disconnect** button.

```
Customer → "Connect with GitHub" button
    → GET /account/oauth/{clientId}/connect           (_loginRequired, confirmation page)
    → POST /account/oauth/{clientId}/connect          (password or e-mail code, stores connect intent)
    → provider authorization page
    → GET /account/oauth/{clientId}/callback          (same endpoint as login, intent from session)
    → profile page (success flash)

Customer → "Disconnect" button
    → POST /account/oauth/{clientId}/disconnect       (_loginRequired)
    → profile page (success flash)
```

Connecting asks the customer to confirm first. Otherwise anyone with access to a logged-in session could connect their
own provider account, which disables the password login (see **Disable password login**) and locks the customer out.

- Customers who can log in with their password enter it. The attempts share core's login throttle.
- Customers without a usable password — password login disabled by a passkey setting, by a connected provider or by an
  enforced e-mail domain — get a 6-digit code by e-mail (mail template type `tinect_login.oauth_connect_code`, valid for
  10 minutes, 5 attempts). The mails per customer are throttled together with the 2FA login codes.

After connecting, and after linking an existing account by e-mail on login, the customer gets the mail
**Social login connected** (flow event `tinect_login.oauth.connected`, mail template type `tinect_login.oauth_connected`)
with time, shortened IP address and device. Connecting from the profile also ends the customer's other sessions, the
current one stays. Removing a connection sends **Social login removed** (flow event `tinect_login.oauth.disconnected`,
mail template type `tinect_login.oauth_disconnected`) with the same details. Change or turn them off in the Flow Builder.

### Adding a custom provider

1. Create a class that extends `Tinect\StorefrontLoginMethods\OAuth\Contract\ClientProviderContract`:

```php
use Tinect\StorefrontLoginMethods\OAuth\Contract\ClientContract;
use Tinect\StorefrontLoginMethods\OAuth\Contract\ClientProviderContract;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class MyProviderClientProvider extends ClientProviderContract
{
    public function provides(): string
    {
        return 'my_provider';
    }

    public function getConfigurationTemplate(): OptionsResolver
    {
        $resolver = parent::getConfigurationTemplate();
        $resolver->setRequired(['clientId', 'clientSecret']);
        $resolver->setAllowedTypes('clientId', 'string');
        $resolver->setAllowedTypes('clientSecret', 'string');
        return $resolver;
    }

    public function provideClient(array $resolvedConfig): ClientContract
    {
        return new MyProviderClient($resolvedConfig);
    }
}
```

2. The class is auto-tagged via `_instanceof: ClientProviderContract` — no service registration needed.

3. Add an admin Vue.js component named `tinect-oauth-provider-my-provider-settings` (kebab-case of `my_provider`) to render the config fields, and import it in `main.js`.

### Routes

| Name                               | Path | Method |
|------------------------------------|---|---|
| `widgets.tinect.oauth.redirect`    | `/account/oauth/{clientId}` | GET |
| `widgets.tinect.oauth.connect`     | `/account/oauth/{clientId}/connect` | GET |
| `frontend.tinect.oauth.connect.confirm` | `/account/oauth/{clientId}/connect` | POST |
| `frontend.tinect.oauth.connect.resend` | `/account/oauth/{clientId}/connect/resend` | POST |
| `tinect.oauth.callback`            | `/account/oauth/{clientId}/callback` | GET |
| `widgets.tinect.oauth.disconnect`  | `/account/oauth/{clientId}/disconnect` | POST |

### Events

The plugin dispatches the following events that you can subscribe to:

| Event class | Fired when |
|---|---|
| `OAuthCustomerRegisteredEvent` | A new customer account was created via OAuth |
| `OAuthCustomerConnectedEvent` | A provider account was connected: from the profile, or by linking an existing account by e-mail on login. Not fired again when the same provider account was connected before |
| `OAuthAccountConnectedEvent` | Flow event `tinect_login.oauth.connected`, fired for every `OAuthCustomerConnectedEvent`, sends the **Social login connected** mail |
| `OAuthCustomerDisconnectedEvent` | A customer disconnected a provider from their profile. Not fired when nothing was connected |
| `OAuthAccountDisconnectedEvent` | Flow event `tinect_login.oauth.disconnected`, fired for every `OAuthCustomerDisconnectedEvent`, sends the **Social login removed** mail |
| `OAuthCustomerEmailUpdatedEvent` | A customer's email was updated on login (requires **Update email address on every login**) |
| `OAuthCustomerEmailUpdateConflictEvent` | Email update was skipped because the new email is already used by another account |

`OAuthCustomerResolveEvent` runs after lookup of an existing connection and before email-based linking or registration. Subscribers can set `allowEmailLinking = false` to require customers to sign in with their password and connect accounts explicitly. Existing connections still log in normally. The event includes the exact client ID and sales-channel context; it also runs when the login starts in an already authenticated session.

All events are in the `Tinect\StorefrontLoginMethods\OAuth\Event` namespace.

### Data Protection (GDPR / DSGVO)

> **Disclaimer:** This section is provided as a technical orientation for shop operators and is neither complete nor legally binding. It does not constitute legal advice. Data protection requirements depend on your specific setup, jurisdiction, and business context. Always consult a qualified legal professional before publishing or updating your privacy policy.

This section helps shop operators understand what personal data the plugin processes so they can update their privacy policy accordingly.

#### Data stored by the plugin

The plugin creates one database record per customer–provider connection (`tinect_login_oauth_customer_key`):

| Field | Content |
|---|---|
| `customer_id` | Reference to the Shopware customer |
| `client_id` | Reference to the configured OAuth provider |
| `primary_key` | The provider-side user identifier (e.g. GitHub user ID, OIDC `sub` claim) |
| `created_at` / `updated_at` | Timestamps |

Name and e-mail address are stored in the standard Shopware `customer` table — not in any plugin-specific table.

**Access tokens are never persisted.** They are only held in memory for the duration of a single request.

#### Data received from third-party providers

During login the plugin contacts the provider's API server-side to exchange the authorisation code and retrieve the user's profile. The following providers are built in:

| Provider | API endpoint | Remarks |
|---|---|---|
| GitHub | `api.github.com` (USA) | Data transfer to a third country; cover via EU–US DPF or SCCs |
| Google Mail | `accounts.google.com` | EU–US DPF |
| Microsoft Entra ID | Configurable (Azure) | EU data centres available depending on tenant configuration |
| OpenID Connect (generic) | Configurable | Depends on the provider chosen by the shop operator |

#### Deletion

When a customer account is deleted from Shopware, all associated OAuth keys are deleted automatically via `ON DELETE CASCADE`. Customers can also disconnect individual providers themselves from their account profile page.

#### Note on registration consent

When the plugin automatically creates a new customer account, it sets `acceptedDataProtection = true` internally so that Shopware accepts the registration. The plugin does **not** display a consent checkbox during the OAuth flow. Shop operators must ensure that consent to the privacy policy is obtained before the customer initiates the OAuth login — for example by adding a checkbox or notice to the storefront login template.

#### What to mention in your privacy policy

- That customers can log in via third-party OAuth providers (list the ones you have configured).
- Which personal data is received from each provider (e-mail address, name, provider user ID).
- That the provider user ID is stored to maintain the login connection.
- If **Update email address on every login** is enabled: that the e-mail address stored in the shop may be updated on each login to reflect the provider's current value.
- The legal basis for the processing (typically Art. 6(1)(b) GDPR — performance of a contract).
- For providers outside the EU/EEA: the mechanism used for the third-country transfer (EU–US DPF, SCCs, etc.).


#### Verified email addresses

`User::verifiedEmails` contains only addresses explicitly verified by the identity service. OIDC clients require the boolean `email_verified` claim; GitHub always checks its email endpoint, including when the public profile contains an email. Custom clients must populate this list themselves. Missing or false verification never counts as verified.

Automatic email-based linking and email updates use verified addresses only. Existing key mappings remain scoped to the configured client. When Shopware requires double opt-in, a verified primary email confirms a newly registered customer without sending a confirmation email. Otherwise the normal confirmation email is sent and login is refused until the customer confirms it. Existing unconfirmed customers also cannot bypass double opt-in through a linked identity.

#### Completing additional registration details

Subscribe to `OAuthCustomerRegistrationEvent` to modify its server-side `data` before validation (for example a required phone placeholder) and set `deferCompletion = true` when your shop needs additional details or consent. The plugin persists its internal `tinect_oauth_registration_pending` custom field before registration events run, and suppresses `CustomerRegisterEvent` until completion, including after a later email confirmation.

After validating and saving the additional data, call `RegistrationCompletionService::complete($customerId, $salesChannelContext)`. It clears the flag and dispatches `CustomerRegisterEvent` with the completed customer, independently of double-opt-in configuration. Repeated completion calls do not redispatch the event. `OAuthCustomerRegisteredEvent` still reports initial account creation; use the core registration event for completed registrations.

A shop enabling deferred completion must gate its own protected operations while `RegistrationCompletionService::isPending($customer)` is true. Page redirects alone do not enforce this: check business operations such as order creation for Store API and AJAX requests too. The plugin does not choose a profile form or its business-specific validation rules.

#### Account chooser and consent prompts

Google and generic OIDC settings accept an optional `prompt` string. Google defaults to `select_account` so customers can choose an account; generic OIDC defaults to an empty string. Set an empty string to use the identity service's default, or enter its supported space-separated prompt values. The plugin sends the parameter once and does not force repeated consent. Set `consent` explicitly only when your integration requires reauthorization. Existing Google configurations without the field also use the account chooser.

## 🛡️ Two-factor authentication

### Features
- Authenticator apps (TOTP), for example Google Authenticator, Microsoft Authenticator, Authy, Bitwarden, ...
- Codes by e-mail
- Enforce 2FA for customers (falls back to codes by e-mail), also only for customers with specific e-mail domains
- Trusted devices: customers can skip the second factor on a browser for a configurable number of days, and see and
  revoke their trusted devices in their profile
- Turning 2FA off and switching from e-mail codes to an app need the password. The attempts share core's login
  throttle, so a hijacked session can not guess the password there
- Administration: active method and trusted devices in the customer detail page, remove the 2FA of a customer
- Dashboard widgets for [Frosh Admin Dashboard](https://github.com/FriendsOfShopware/FroshAdminDashboard) (optional,
  group "Two-factor authentication", requires the `customer.viewer` privilege), each filterable by sales channel:
  - 2FA usage: protected customers and their share of all customers who can log in (active, no guests, double opt-in
    confirmed), split into app, chosen and enforced e-mail codes
  - 2FA activations: chart of apps set up and e-mail codes chosen per day for the last 7 to 360 days
  - Recently activated 2FA: the latest activations with their customers and method
- Local QR code generation

2FA for customers is turned off after installing. Turn it on in the plugin configuration ("Enable 2FA for customers").

### Passkeys and social login

A login with a passkey does not ask for the second factor: the passkey is already secured by the customer's device
(fingerprint, face or PIN). A social login does not ask for it either, the account at the provider has its own login and
often its own 2FA. Turn off "Skip 2FA after passkey login" or "Skip 2FA after social login" in the plugin configuration
to ask for the code after these logins as well, e.g. when enforcing 2FA for employees. Both can be set per sales channel.
Trusted devices skip the second factor after every login method.
The 2FA for administration users stays in [shopware6-two-factor-auth](https://github.com/tinect/shopware6-two-factor-auth).

### Codes by e-mail

Customers can choose codes by e-mail instead of an authenticator app in their profile. With "Enforce 2FA for customers"
turned on, every customer without an app gets a code by e-mail on login. The mail uses the template type
"Two-factor authentication: login code" (`tinect_login.2fa_email_code`), which can be edited in the administration
under Settings > Email templates. It gets the variables `customer`, `code`, `expiresInMinutes` and `salesChannel`.

A code is valid for 10 minutes and for 5 attempts. Mails per customer are throttled with Shopware's `reset_password`
rate limiter. Accounts created through registration are logged in without a code.

Customers can tick "Trust this device" on the verification page to skip the second factor on that browser for the
number of days set in the plugin configuration (0 turns the option off). The browser gets a cookie with a random token,
only its hash is stored with the customer. Customers see their trusted devices with browser, operating system and last
use in their profile and can remove single devices or all of them. Changing the password, turning 2FA off or switching
the method ends the trust on all devices. Expired devices are removed whenever a device is trusted.

When customers turn 2FA off in their profile, they get the mail **Two-factor authentication turned off** (flow event
`tinect_login.2fa.disabled`, mail template type `tinect_login.2fa_disabled`) with time, shortened IP address and
device, so a hijacked session turning it off does not go unnoticed. Removing 2FA in the administration sends no mail.

The customer detail page in the administration shows the active method and the number of trusted devices. Admins with
`customer:update` can remove the app and the e-mail choice there, for example after a customer lost their phone, and
revoke all trusted devices. With enforcing turned on, the customer
then gets codes by e-mail.

To enforce 2FA only for some customers, for example employees or business partners, list their e-mail domains in
"Enforce 2FA for e-mail domains", one per line or separated by commas. Customers whose e-mail address has exactly one of
these domains are handled as if "Enforce 2FA for customers" was turned on; subdomains have to be listed separately.
Like all options, the list can be set per sales channel.

Enforcing only applies to the storefront. Store API logins ask for the authenticator app code, or for an e-mail code
if the customer chose codes by e-mail.

Every app code is accepted only once, also within its 30 second window.


### Store API

Customers with 2FA enabled have to send their one-time password with the login request as `tinect2faOtp`:

```
POST /store-api/account/login
{"email": "customer@example.com", "password": "...", "tinect2faOtp": "123456"}
```

Without it the request fails with a `401` and the error code `TINECT_2FA__OTP_REQUIRED`, so the frontend knows to ask for
the code and send the login again. A wrong code returns `TINECT_2FA__OTP_INVALID`.

Customers who chose codes by e-mail log in in two steps. The first login, without a code, sends the code by e-mail and
fails with a `401`, the error code `TINECT_2FA__EMAIL_CODE_REQUIRED` and a challenge in `meta.parameters.challenge`.
Send the login again with the code and that challenge:

```
POST /store-api/account/login
{"email": "customer@example.com", "password": "...", "tinect2faOtp": "123456", "tinect2faChallenge": "..."}
```

A challenge is valid for 10 minutes and for 5 attempts. A login without code or challenge sends a new code and
replaces the old challenge; sending too many codes returns core's `CHECKOUT__CUSTOMER_AUTH_THROTTLED`. If the mail
can't be sent, the login fails with `503` and `TINECT_2FA__EMAIL_CODE_NOT_SENT`.

A storefront login that still waits for the second factor can not be used by the Store API either: requests with
`sw-context-source: session` and the storefront session cookie fail with `403` and the error code
`TINECT_2FA__VERIFICATION_PENDING` until the code was entered on the verification page.

## ✉️ Login with code by e-mail

### Features
- Button "Log in without password: code by e-mail" on the storefront login page (`/account/login/code`)
- The customer enters their e-mail address and gets a 6-digit code, valid for 10 minutes and for 5 attempts
- The code only works in the browser that asked for it: only a hash of it is kept, in that browser's session
- Every answer looks the same, whether an account exists for the address or not. An address without account (or
  without permission to log in with a code) gets a placeholder that never matches, with the same wait times
- Requests and attempts are throttled per IP address with the Shopware `login` rate limiter, mails per customer with
  the `reset_password` rate limiter, shared with the 2FA codes by e-mail
- The login keeps the target of the login page, e.g. the checkout

Turned off after installing. Turn it on in the plugin configuration ("Enable login with code by e-mail"), also per
sales channel.

### Who gets a code
Same rules as the password login: active customers, no guests, assigned to the sales channel, double opt-in confirmed.
No code is sent to customers who turned off their password login, for their passkeys or by a social login with
**Disable password login**, as the code replaces the password. E-mail addresses of an enforced domain of a social login
are redirected straight to the provider. All this is checked again right before the login.

### Two-factor authentication
The code replaces the password, not the second factor. Customers with an authenticator app have to enter its code
afterwards. Customers with 2FA codes by e-mail (chosen or enforced) are not asked again: the login code was sent to the
same mailbox. Trusted devices skip the second factor as usual.

### Mail
The mail uses the template type "Login with code by e-mail" (`tinect_login.email_login_code`), which can be edited in the
administration under Settings > Email templates. It gets the variables `customer`, `code`, `expiresInMinutes` and
`salesChannel`. It is sent with Shopware's mail service, so it uses the message queue if the mailer is configured for it.

### Good to know
- Access to the customer's mailbox is enough to log in. This is no new risk: "Forgot password" allows the same.
- The code has to be entered in the browser that asked for it. Reading the mail on another device works, the customer
  only types the code.
- There is no login with code via the Store API yet.

## 🔄 Switching from the single plugins

The plugin never changes or deletes data of the single plugins. It has its own tables, mail templates and flow events
and copies the data of the single plugins once, when it is activated.

1. Deactivate the single plugins (Passkeys, OAuth2/OIDC Storefront Login). Update Two Factor Authentication to 9.0 or
   higher; it only protects administration users from then on.
2. Install and activate this plugin. It can not be activated while one of the single plugins is still active.
3. Check the login methods, then uninstall the single plugins. Keep Two Factor Authentication if administration users
   use it.

With the [deployment helper](https://github.com/shopware/deployment-helper) you can also remove the single plugins
from your `composer.json` and add this one in the same deployment. Their tables stay in the database and are copied
when this plugin is activated.

What is copied:

| From | What |
|---|---|
| Passkeys | passkeys, password login settings, the mail templates and flows of the three passkey mails |
| OAuth2/OIDC Storefront Login | clients with their configuration, linked customer accounts, the privileges of admin roles for the clients |
| Two Factor Authentication | authenticator apps and e-mail code choices of customers, trusted devices, the e-mail code mail templates, the storefront configuration (`storefront*`, per sales channel) |

Changed mail texts are kept. The flows get the new event names (`tinect_login.*`), so the flows of the single plugins
can not send a mail twice. Deactivated flows stay deactivated, and a default flow deleted in the single plugin is
deactivated here. Pending e-mail codes are not copied, they expire within minutes anyway. Entries of customers that no
longer exist are skipped.

After the activation, a notification in the administration lists what was copied and which single plugins can be
uninstalled. The same is shown on the command line:

```bash
bin/console tinect-login:legacy:import --status
```

The copy runs only once per single plugin, so later changes, e.g. a passkey removed by a customer, are not undone. If a
single plugin was still used after the copy, copy its customer data again (it replaces the copied data of that plugin;
mail templates, flows, configuration and privileges are kept):

```bash
bin/console tinect-login:legacy:import passkeys --force   # or: oauth, twoFactor
```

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
