<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Legacy;

use Tinect\StorefrontLoginMethods\Passkey\Event\PasskeyAddedEvent;
use Tinect\StorefrontLoginMethods\Passkey\Event\PasswordLoginDisabledEvent;
use Tinect\StorefrontLoginMethods\Passkey\Event\PasswordLoginEnabledEvent;
use Tinect\StorefrontLoginMethods\Passkey\Mail\PasskeyMails;
use Tinect\StorefrontLoginMethods\TwoFactor\Mail\TwoFactorMails;

/**
 * The single plugins this plugin replaces, with what is copied from each of them.
 * Their tables, mail templates, flows and config are only read, never changed.
 */
enum LegacySource: string
{
    case Passkeys = 'passkeys';
    case OAuth = 'oauth';
    case TwoFactor = 'twoFactor';

    public function pluginName(): string
    {
        return match ($this) {
            self::Passkeys => 'TinectPasskeys',
            self::OAuth => 'TinectOAuth2StorefrontLogin',
            self::TwoFactor => 'TinectTwoFactorAuth',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Passkeys => 'Passkeys',
            self::OAuth => 'OAuth2/OIDC Storefront Login',
            self::TwoFactor => 'Two Factor Authentication',
        };
    }

    /**
     * Source table => own table, in insert order (referenced tables first).
     *
     * @return array<string, string>
     */
    public function tables(): array
    {
        return match ($this) {
            self::Passkeys => [
                'tinect_passkey' => 'tinect_login_passkey',
                'tinect_passkey_customer_setting' => 'tinect_login_customer_setting',
            ],
            self::OAuth => [
                'tinect_oauth_storefront_client' => 'tinect_login_oauth_client',
                'tinect_oauth_storefront_customer_key' => 'tinect_login_oauth_customer_key',
            ],
            // pending e-mail codes (rl_2fa_customer_challenge) expire within minutes, they are not copied
            self::TwoFactor => [
                'rl_2fa_customer_secret' => 'tinect_login_2fa_secret',
                'rl_2fa_customer_email' => 'tinect_login_2fa_email',
                'rl_2fa_trusted_device' => 'tinect_login_2fa_trusted_device',
            ],
        };
    }

    /**
     * Mail template types: old technical name => [own type id, own default template id].
     *
     * @return array<string, array{string, string}>
     */
    public function mailTemplateTypes(): array
    {
        return match ($this) {
            self::Passkeys => [
                'tinect_passkeys.passkey_added' => [PasskeyMails::PASSKEY_ADDED_TYPE_ID, PasskeyMails::PASSKEY_ADDED_TEMPLATE_ID],
                'tinect_passkeys.password_login_disabled' => [PasskeyMails::PASSWORD_LOGIN_DISABLED_TYPE_ID, PasskeyMails::PASSWORD_LOGIN_DISABLED_TEMPLATE_ID],
                'tinect_passkeys.password_login_enabled' => [PasskeyMails::PASSWORD_LOGIN_ENABLED_TYPE_ID, PasskeyMails::PASSWORD_LOGIN_ENABLED_TEMPLATE_ID],
            ],
            self::OAuth => [],
            self::TwoFactor => [
                'tinect_2fa_email_code' => [TwoFactorMails::EMAIL_CODE_TYPE_ID, TwoFactorMails::EMAIL_CODE_TEMPLATE_ID],
            ],
        };
    }

    /**
     * Flow events: old event name => [own event name, own default flow id, old default flow id].
     *
     * @return array<string, array{string, string, string}>
     */
    public function flowEvents(): array
    {
        return match ($this) {
            self::Passkeys => [
                'tinect_passkeys.passkey.added' => [PasskeyAddedEvent::EVENT_NAME, PasskeyMails::PASSKEY_ADDED_FLOW_ID, '019a3a0c5e2e7c4d9f1b2a3c4d5e6f72'],
                'tinect_passkeys.password_login.disabled' => [PasswordLoginDisabledEvent::EVENT_NAME, PasskeyMails::PASSWORD_LOGIN_DISABLED_FLOW_ID, '019a3a0c5e2e7c4d9f1b2a3c4d5e6f82'],
                'tinect_passkeys.password_login.enabled' => [PasswordLoginEnabledEvent::EVENT_NAME, PasskeyMails::PASSWORD_LOGIN_ENABLED_FLOW_ID, '019a3a0c5e2e7c4d9f1b2a3c4d5e6f92'],
            ],
            self::OAuth, self::TwoFactor => [],
        };
    }

    /**
     * Plugin config: old key => own key.
     *
     * @return array<string, string>
     */
    public function configKeys(): array
    {
        return match ($this) {
            self::Passkeys, self::OAuth => [],
            self::TwoFactor => [
                'TinectTwoFactorAuth.config.storefrontEnabled' => 'TinectStorefrontLoginMethods.config.twoFactorEnabled',
                'TinectTwoFactorAuth.config.storefrontCompany' => 'TinectStorefrontLoginMethods.config.twoFactorCompany',
                'TinectTwoFactorAuth.config.storefrontForce' => 'TinectStorefrontLoginMethods.config.twoFactorForce',
                'TinectTwoFactorAuth.config.storefrontForceDomains' => 'TinectStorefrontLoginMethods.config.twoFactorForceDomains',
                'TinectTwoFactorAuth.config.storefrontTrustedDeviceDays' => 'TinectStorefrontLoginMethods.config.twoFactorTrustedDeviceDays',
            ],
        };
    }

    /**
     * ACL privilege prefix: old => own. Covers the entity privileges and the role keys of the administration.
     *
     * @return array<string, string>
     */
    public function aclPrefixes(): array
    {
        return match ($this) {
            self::OAuth => [
                'tinect_oauth_storefront_client' => 'tinect_login_oauth_client',
                'tinect_oauth_storefront_customer_key' => 'tinect_login_oauth_customer_key',
            ],
            self::Passkeys, self::TwoFactor => [],
        };
    }

    /**
     * The 2FA plugin keeps the 2FA of administration users from 9.0 on. Only versions with the customer 2FA collide.
     */
    public function collisionClass(): ?string
    {
        return match ($this) {
            self::TwoFactor => 'Tinect\TwoFactorAuth\Subscriber\CustomerLoginSubscriber',
            self::Passkeys, self::OAuth => null,
        };
    }

    public function markerKey(): string
    {
        return 'TinectStorefrontLoginMethods.legacy.' . $this->value . 'ImportedAt';
    }
}
