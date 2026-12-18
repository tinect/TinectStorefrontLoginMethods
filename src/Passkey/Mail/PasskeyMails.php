<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Passkey\Mail;

/**
 * Ids and default texts of the passkey mails.
 *
 * @phpstan-import-type MailTexts from \Tinect\StorefrontLoginMethods\Login\Mail\MailFlowInstaller
 */
final class PasskeyMails
{
    final public const PASSKEY_ADDED_TYPE = 'tinect_login.passkey_added';

    final public const PASSKEY_ADDED_TYPE_ID = '1ec273aeb48742bd9f3ed3835a2fecf3';

    final public const PASSKEY_ADDED_TEMPLATE_ID = '749e9d772e3c47b3b248601673df355d';

    final public const PASSKEY_ADDED_FLOW_ID = 'b11f93e682f0433c86b26c5ace13ebf5';

    final public const PASSWORD_LOGIN_DISABLED_TYPE = 'tinect_login.password_login_disabled';

    final public const PASSWORD_LOGIN_DISABLED_TYPE_ID = '37d1f17d5bd34de381cae31d9caa67ed';

    final public const PASSWORD_LOGIN_DISABLED_TEMPLATE_ID = '7060872b27b7474b923ec687655bac08';

    final public const PASSWORD_LOGIN_DISABLED_FLOW_ID = '446163dbdfa147ecac4477cb5710e6c6';

    final public const PASSWORD_LOGIN_ENABLED_TYPE = 'tinect_login.password_login_enabled';

    final public const PASSWORD_LOGIN_ENABLED_TYPE_ID = '7009f3e0740245bcb241b3cfff3c3df1';

    final public const PASSWORD_LOGIN_ENABLED_TEMPLATE_ID = 'd45b6e6b06994b38a77a705878eef181';

    final public const PASSWORD_LOGIN_ENABLED_FLOW_ID = '31019601621c4ce68ac6c0ce6138c53a';

    final public const FLOW_IDS = [
        self::PASSKEY_ADDED_FLOW_ID,
        self::PASSWORD_LOGIN_DISABLED_FLOW_ID,
        self::PASSWORD_LOGIN_ENABLED_FLOW_ID,
    ];

    final public const TYPE_IDS = [
        self::PASSKEY_ADDED_TYPE_ID,
        self::PASSWORD_LOGIN_DISABLED_TYPE_ID,
        self::PASSWORD_LOGIN_ENABLED_TYPE_ID,
    ];

    private const PASSKEYS_URL = '{{ rawUrl(\'frontend.tinect-passkeys.page\', [], salesChannel.domains|first.url) }}';

    /**
     * @return array<'de'|'en', MailTexts>
     */
    public static function passkeyAdded(): array
    {
        return [
            'en' => [
                'typeName' => 'Passkey added',
                'subject' => 'A new passkey was added to your account',
                'description' => 'Security notice to the customer when a passkey was added',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>a new passkey was just added to your customer account at {{ salesChannel.translated.name }}:</p>
    <p>
        {% if createdAt|default %}Time: {{ createdAt|format_datetime('medium', 'short', locale='en-GB') }}<br>{% endif %}
        {% if device|default %}Device: {{ device }}<br>{% endif %}
        {% if ipAddress|default %}IP address (shortened): {{ ipAddress }}<br>{% endif %}
        Name chosen when adding: "{{ passkeyName|e }}"
    </p>
    <p>If this was you, there is nothing else to do.</p>
    <p>If this was not you, please remove the passkey in your account right away and change your password:<br>
        <a href="{{ profileUrl }}">{{ profileUrl }}</a></p>
</div>
TWIG,
                'plain' => <<<'TWIG'
{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},

a new passkey was just added to your customer account at {{ salesChannel.translated.name }}:

{% if createdAt|default %}Time: {{ createdAt|format_datetime('medium', 'short', locale='en-GB') }}
{% endif %}{% if device|default %}Device: {{ device }}
{% endif %}{% if ipAddress|default %}IP address (shortened): {{ ipAddress }}
{% endif %}Name chosen when adding: "{{ passkeyName }}"

If this was you, there is nothing else to do.

If this was not you, please remove the passkey in your account right away and change your password:
{{ profileUrl }}
TWIG,
            ],
            'de' => [
                'typeName' => 'Passkey hinzugefügt',
                'subject' => 'Neuer Passkey zu Ihrem Kundenkonto hinzugefügt',
                'description' => 'Sicherheitshinweis an den Kunden, wenn ein Passkey hinzugefügt wurde',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>zu Ihrem Kundenkonto bei {{ salesChannel.translated.name }} wurde soeben ein neuer Passkey hinzugefügt:</p>
    <p>
        {% if createdAt|default %}Zeitpunkt: {{ createdAt|format_datetime('medium', 'short', locale='de-DE') }}<br>{% endif %}
        {% if device|default %}Gerät: {{ device }}<br>{% endif %}
        {% if ipAddress|default %}IP-Adresse (gekürzt): {{ ipAddress }}<br>{% endif %}
        Beim Hinzufügen gewählte Bezeichnung: „{{ passkeyName|e }}“
    </p>
    <p>Wenn Sie das waren, ist nichts weiter zu tun.</p>
    <p>Wenn nicht, entfernen Sie den Passkey bitte umgehend in Ihrem Kundenkonto und ändern Sie Ihr Passwort:<br>
        <a href="{{ profileUrl }}">{{ profileUrl }}</a></p>
</div>
TWIG,
                'plain' => <<<'TWIG'
{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},

zu Ihrem Kundenkonto bei {{ salesChannel.translated.name }} wurde soeben ein neuer Passkey hinzugefügt:

{% if createdAt|default %}Zeitpunkt: {{ createdAt|format_datetime('medium', 'short', locale='de-DE') }}
{% endif %}{% if device|default %}Gerät: {{ device }}
{% endif %}{% if ipAddress|default %}IP-Adresse (gekürzt): {{ ipAddress }}
{% endif %}Beim Hinzufügen gewählte Bezeichnung: „{{ passkeyName }}“

Wenn Sie das waren, ist nichts weiter zu tun.

Wenn nicht, entfernen Sie den Passkey bitte umgehend in Ihrem Kundenkonto und ändern Sie Ihr Passwort:
{{ profileUrl }}
TWIG,
            ],
        ];
    }

    /**
     * @return array<'de'|'en', MailTexts>
     */
    public static function passwordLoginDisabled(): array
    {
        $url = self::PASSKEYS_URL;

        return [
            'en' => [
                'typeName' => 'Password login disabled',
                'subject' => 'Password login disabled for your account',
                'description' => 'Security notice to the customer when the password login was disabled',
                'html' => <<<TWIG
<div style="font-family:arial; font-size:12px;">
    <p>{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>the password login was just disabled for your customer account at {{ salesChannel.translated.name }}. From now on, you log in with your passkey only.</p>
    <p>If this was not you, please use "Forgot password" on the login page right away. This enables the password login again. Then check your passkeys in your account:<br>
        <a href="{$url}">{$url}</a></p>
</div>
TWIG,
                'plain' => <<<TWIG
{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},

the password login was just disabled for your customer account at {{ salesChannel.translated.name }}. From now on, you log in with your passkey only.

If this was not you, please use "Forgot password" on the login page right away. This enables the password login again. Then check your passkeys in your account:
{$url}
TWIG,
            ],
            'de' => [
                'typeName' => 'Anmeldung per Passwort deaktiviert',
                'subject' => 'Anmeldung per Passwort für Ihr Kundenkonto deaktiviert',
                'description' => 'Sicherheitshinweis an den Kunden, wenn die Anmeldung per Passwort deaktiviert wurde',
                'html' => <<<TWIG
<div style="font-family:arial; font-size:12px;">
    <p>{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>für Ihr Kundenkonto bei {{ salesChannel.translated.name }} wurde soeben die Anmeldung per Passwort deaktiviert. Sie melden sich ab sofort nur noch mit Ihrem Passkey an.</p>
    <p>Wenn Sie das nicht waren, nutzen Sie bitte umgehend „Passwort vergessen“ auf der Anmeldeseite. Damit wird die Anmeldung per Passwort wieder aktiviert. Prüfen Sie anschließend Ihre Passkeys im Kundenkonto:<br>
        <a href="{$url}">{$url}</a></p>
</div>
TWIG,
                'plain' => <<<TWIG
{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},

für Ihr Kundenkonto bei {{ salesChannel.translated.name }} wurde soeben die Anmeldung per Passwort deaktiviert. Sie melden sich ab sofort nur noch mit Ihrem Passkey an.

Wenn Sie das nicht waren, nutzen Sie bitte umgehend „Passwort vergessen“ auf der Anmeldeseite. Damit wird die Anmeldung per Passwort wieder aktiviert. Prüfen Sie anschließend Ihre Passkeys im Kundenkonto:
{$url}
TWIG,
            ],
        ];
    }

    /**
     * @return array<'de'|'en', MailTexts>
     */
    public static function passwordLoginEnabled(): array
    {
        $url = self::PASSKEYS_URL;

        $enReason = <<<'TWIG'
{% if reason == 'recovery' %}because your password was reset via "Forgot password"{% elseif reason == 'lastPasskeyRemoved' %}because the last passkey was removed from your account{% elseif reason == 'administration' %}by our customer service{% else %}in your account settings{% endif %}
TWIG;
        $deReason = <<<'TWIG'
{% if reason == 'recovery' %}weil Ihr Passwort über „Passwort vergessen“ neu gesetzt wurde{% elseif reason == 'lastPasskeyRemoved' %}weil der letzte Passkey aus Ihrem Kundenkonto entfernt wurde{% elseif reason == 'administration' %}durch unseren Kundenservice{% else %}in Ihren Kontoeinstellungen{% endif %}
TWIG;

        return [
            'en' => [
                'typeName' => 'Password login enabled',
                'subject' => 'Password login enabled again for your account',
                'description' => 'Security notice to the customer when the password login was enabled again',
                'html' => <<<TWIG
<div style="font-family:arial; font-size:12px;">
    <p>{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>the password login for your customer account at {{ salesChannel.translated.name }} was just enabled again {$enReason}.</p>
    <p>If this was not you, please change your password right away and check your passkeys in your account:<br>
        <a href="{$url}">{$url}</a></p>
</div>
TWIG,
                'plain' => <<<TWIG
{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},

the password login for your customer account at {{ salesChannel.translated.name }} was just enabled again {$enReason}.

If this was not you, please change your password right away and check your passkeys in your account:
{$url}
TWIG,
            ],
            'de' => [
                'typeName' => 'Anmeldung per Passwort wieder aktiviert',
                'subject' => 'Anmeldung per Passwort für Ihr Kundenkonto wieder aktiviert',
                'description' => 'Sicherheitshinweis an den Kunden, wenn die Anmeldung per Passwort wieder aktiviert wurde',
                'html' => <<<TWIG
<div style="font-family:arial; font-size:12px;">
    <p>{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>für Ihr Kundenkonto bei {{ salesChannel.translated.name }} wurde soeben die Anmeldung per Passwort wieder aktiviert, {$deReason}.</p>
    <p>Wenn Sie das nicht waren, ändern Sie bitte umgehend Ihr Passwort und prüfen Sie Ihre Passkeys im Kundenkonto:<br>
        <a href="{$url}">{$url}</a></p>
</div>
TWIG,
                'plain' => <<<TWIG
{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},

für Ihr Kundenkonto bei {{ salesChannel.translated.name }} wurde soeben die Anmeldung per Passwort wieder aktiviert, {$deReason}.

Wenn Sie das nicht waren, ändern Sie bitte umgehend Ihr Passwort und prüfen Sie Ihre Passkeys im Kundenkonto:
{$url}
TWIG,
            ],
        ];
    }
}
