<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\TwoFactor\Mail;

use Tinect\StorefrontLoginMethods\TwoFactor\Service\EmailCodeService;

/**
 * Ids and default texts of the two-factor authentication mails. The login code is sent directly, not by a flow.
 *
 * @phpstan-import-type MailTexts from \Tinect\StorefrontLoginMethods\Login\Mail\MailFlowInstaller
 */
final class TwoFactorMails
{
    final public const EMAIL_CODE_TYPE = EmailCodeService::MAIL_TEMPLATE_TYPE;

    final public const EMAIL_CODE_TYPE_ID = '9d9ce6cde95945e2945c112c07e5a185';

    final public const EMAIL_CODE_TEMPLATE_ID = 'f3c113fd97704cf2adb0e4bc9fc9fd5f';

    final public const DISABLED_TYPE = 'tinect_login.2fa_disabled';

    final public const DISABLED_TYPE_ID = '72a087a2051f4984999158f50f2bbd8d';

    final public const DISABLED_TEMPLATE_ID = '5e25503c766e4bcd831609768cb7cc15';

    final public const DISABLED_FLOW_ID = 'acc48f4a7c4249dc8884d8d5330931ca';

    final public const FLOW_IDS = [
        self::DISABLED_FLOW_ID,
    ];

    final public const TYPE_IDS = [
        self::EMAIL_CODE_TYPE_ID,
        self::DISABLED_TYPE_ID,
    ];

    /**
     * @return array<'de'|'en', MailTexts>
     */
    public static function emailCode(): array
    {
        return [
            'en' => [
                'typeName' => 'Two-factor authentication: login code',
                'subject' => 'Your login code for {{ salesChannel.translated.name }}',
                'description' => 'Two-factor authentication: login code',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>Hello {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>your login code is:</p>
    <p style="font-size:24px; font-weight:bold; letter-spacing:4px;">{{ code }}</p>
    <p>The code is valid for {{ expiresInMinutes }} minutes.</p>
    <p>If you did not try to log in, change your password right away. Someone knows it.</p>
</div>
TWIG,
                'plain' => <<<'TWIG'
Hello {{ customer.firstName }} {{ customer.lastName }},

your login code is: {{ code }}

The code is valid for {{ expiresInMinutes }} minutes.

If you did not try to log in, change your password right away. Someone knows it.
TWIG,
            ],
            'de' => [
                'typeName' => 'Zwei-Faktor-Authentifizierung: Anmeldecode',
                'subject' => 'Ihr Anmeldecode für {{ salesChannel.translated.name }}',
                'description' => 'Zwei-Faktor-Authentifizierung: Anmeldecode',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>Hallo {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>Ihr Anmeldecode lautet:</p>
    <p style="font-size:24px; font-weight:bold; letter-spacing:4px;">{{ code }}</p>
    <p>Der Code ist {{ expiresInMinutes }} Minuten gültig.</p>
    <p>Falls Sie sich nicht anmelden wollten, ändern Sie bitte umgehend Ihr Passwort. Jemand anderes kennt es.</p>
</div>
TWIG,
                'plain' => <<<'TWIG'
Hallo {{ customer.firstName }} {{ customer.lastName }},

Ihr Anmeldecode lautet: {{ code }}

Der Code ist {{ expiresInMinutes }} Minuten gültig.

Falls Sie sich nicht anmelden wollten, ändern Sie bitte umgehend Ihr Passwort. Jemand anderes kennt es.
TWIG,
            ],
        ];
    }

    /**
     * @return array<'de'|'en', MailTexts>
     */
    public static function disabled(): array
    {
        return [
            'en' => [
                'typeName' => 'Two-factor authentication turned off',
                'subject' => 'Two-factor authentication was turned off for your account',
                'description' => 'Security notice to the customer when they turned off two-factor authentication',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>two-factor authentication was just turned off for your customer account at {{ salesChannel.translated.name }}. From now on, your password is enough to sign in.</p>
    <p>
        {% if createdAt|default %}Time: {{ createdAt|format_datetime('medium', 'short', locale='en-GB') }}<br>{% endif %}
        {% if device|default %}Device: {{ device }}<br>{% endif %}
        {% if ipAddress|default %}IP address (shortened): {{ ipAddress }}<br>{% endif %}
    </p>
    <p>If this was you, there is nothing else to do.</p>
    <p>If this was not you, someone else has access to your account. Please change your password right away, turn two-factor authentication on again and contact us:<br>
        <a href="{{ profileUrl }}">{{ profileUrl }}</a></p>
</div>
TWIG,
                'plain' => <<<'TWIG'
{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},

two-factor authentication was just turned off for your customer account at {{ salesChannel.translated.name }}. From now on, your password is enough to sign in.

{% if createdAt|default %}Time: {{ createdAt|format_datetime('medium', 'short', locale='en-GB') }}
{% endif %}{% if device|default %}Device: {{ device }}
{% endif %}{% if ipAddress|default %}IP address (shortened): {{ ipAddress }}
{% endif %}

If this was you, there is nothing else to do.

If this was not you, someone else has access to your account. Please change your password right away, turn two-factor authentication on again and contact us:
{{ profileUrl }}
TWIG,
            ],
            'de' => [
                'typeName' => 'Zwei-Faktor-Authentifizierung deaktiviert',
                'subject' => 'Zwei-Faktor-Authentifizierung für Ihr Kundenkonto deaktiviert',
                'description' => 'Sicherheitshinweis an den Kunden, wenn er die Zwei-Faktor-Authentifizierung deaktiviert hat',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>die Zwei-Faktor-Authentifizierung wurde soeben für Ihr Kundenkonto bei {{ salesChannel.translated.name }} deaktiviert. Ab sofort genügt Ihr Passwort für die Anmeldung.</p>
    <p>
        {% if createdAt|default %}Zeitpunkt: {{ createdAt|format_datetime('medium', 'short', locale='de-DE') }}<br>{% endif %}
        {% if device|default %}Gerät: {{ device }}<br>{% endif %}
        {% if ipAddress|default %}IP-Adresse (gekürzt): {{ ipAddress }}<br>{% endif %}
    </p>
    <p>Wenn Sie das waren, ist nichts weiter zu tun.</p>
    <p>Wenn nicht, hat jemand anderes Zugriff auf Ihr Kundenkonto. Bitte ändern Sie umgehend Ihr Passwort, aktivieren Sie die Zwei-Faktor-Authentifizierung wieder und kontaktieren Sie uns:<br>
        <a href="{{ profileUrl }}">{{ profileUrl }}</a></p>
</div>
TWIG,
                'plain' => <<<'TWIG'
{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},

die Zwei-Faktor-Authentifizierung wurde soeben für Ihr Kundenkonto bei {{ salesChannel.translated.name }} deaktiviert. Ab sofort genügt Ihr Passwort für die Anmeldung.

{% if createdAt|default %}Zeitpunkt: {{ createdAt|format_datetime('medium', 'short', locale='de-DE') }}
{% endif %}{% if device|default %}Gerät: {{ device }}
{% endif %}{% if ipAddress|default %}IP-Adresse (gekürzt): {{ ipAddress }}
{% endif %}

Wenn Sie das waren, ist nichts weiter zu tun.

Wenn nicht, hat jemand anderes Zugriff auf Ihr Kundenkonto. Bitte ändern Sie umgehend Ihr Passwort, aktivieren Sie die Zwei-Faktor-Authentifizierung wieder und kontaktieren Sie uns:
{{ profileUrl }}
TWIG,
            ],
        ];
    }
}
