<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Mail;

use Tinect\StorefrontLoginMethods\TwoFactor\Service\EmailCodeService;

/**
 * Ids and default texts of the social login mails.
 *
 * @phpstan-import-type MailTexts from \Tinect\StorefrontLoginMethods\Login\Mail\MailFlowInstaller
 */
final class OAuthMails
{
    final public const CONNECTED_TYPE = 'tinect_login.oauth_connected';

    final public const CONNECTED_TYPE_ID = '4afb8d12852e4303acc5e93d9be32930';

    final public const CONNECTED_TEMPLATE_ID = 'ccbb7ad816494335bdd0e77e7047ea36';

    final public const CONNECTED_FLOW_ID = 'dc2f91256b3a4df9b2e481687f702025';

    /**
     * Sent directly, not by a flow, see EmailCodeService
     */
    final public const CONNECT_CODE_TYPE = EmailCodeService::OAUTH_CONNECT_MAIL_TEMPLATE_TYPE;

    final public const CONNECT_CODE_TYPE_ID = 'a9839769c26d41ee9d32830695ef282f';

    final public const CONNECT_CODE_TEMPLATE_ID = 'cd92b09818d24fe69a10f94cc37dc3f6';

    final public const DISCONNECTED_TYPE = 'tinect_login.oauth_disconnected';

    final public const DISCONNECTED_TYPE_ID = '842b7701a8d54472a5704200dcc0cac0';

    final public const DISCONNECTED_TEMPLATE_ID = '9eb63ef3f2574ff6bd4370066d12a601';

    final public const DISCONNECTED_FLOW_ID = '0e2d7376a72f4604bf6248c5fb3c5a6a';

    final public const FLOW_IDS = [
        self::CONNECTED_FLOW_ID,
        self::DISCONNECTED_FLOW_ID,
    ];

    final public const TYPE_IDS = [
        self::CONNECTED_TYPE_ID,
        self::CONNECT_CODE_TYPE_ID,
        self::DISCONNECTED_TYPE_ID,
    ];

    /**
     * @return array<'de'|'en', MailTexts>
     */
    public static function connected(): array
    {
        return [
            'en' => [
                'typeName' => 'Social login connected',
                'subject' => 'A sign-in with {{ providerName }} was connected to your account',
                'description' => 'Security notice to the customer when a social login account was connected',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>your customer account at {{ salesChannel.translated.name }} was just connected to a {{ providerName|e }} account. You can now sign in with {{ providerName|e }}.</p>
    <p>
        {% if createdAt|default %}Time: {{ createdAt|format_datetime('medium', 'short', locale='en-GB') }}<br>{% endif %}
        {% if device|default %}Device: {{ device }}<br>{% endif %}
        {% if ipAddress|default %}IP address (shortened): {{ ipAddress }}<br>{% endif %}
    </p>
    <p>If this was you, there is nothing else to do.</p>
    <p>If this was not you, please remove the connection in your account right away and contact us:<br>
        <a href="{{ profileUrl }}">{{ profileUrl }}</a></p>
</div>
TWIG,
                'plain' => <<<'TWIG'
{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},

your customer account at {{ salesChannel.translated.name }} was just connected to a {{ providerName }} account. You can now sign in with {{ providerName }}.

{% if createdAt|default %}Time: {{ createdAt|format_datetime('medium', 'short', locale='en-GB') }}
{% endif %}{% if device|default %}Device: {{ device }}
{% endif %}{% if ipAddress|default %}IP address (shortened): {{ ipAddress }}
{% endif %}

If this was you, there is nothing else to do.

If this was not you, please remove the connection in your account right away and contact us:
{{ profileUrl }}
TWIG,
            ],
            'de' => [
                'typeName' => 'Social Login verbunden',
                'subject' => 'Anmeldung mit {{ providerName }} mit Ihrem Kundenkonto verbunden',
                'description' => 'Sicherheitshinweis an den Kunden, wenn ein Social-Login-Konto verbunden wurde',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>Ihr Kundenkonto bei {{ salesChannel.translated.name }} wurde soeben mit einem {{ providerName|e }}-Konto verbunden. Sie können sich jetzt mit {{ providerName|e }} anmelden.</p>
    <p>
        {% if createdAt|default %}Zeitpunkt: {{ createdAt|format_datetime('medium', 'short', locale='de-DE') }}<br>{% endif %}
        {% if device|default %}Gerät: {{ device }}<br>{% endif %}
        {% if ipAddress|default %}IP-Adresse (gekürzt): {{ ipAddress }}<br>{% endif %}
    </p>
    <p>Wenn Sie das waren, ist nichts weiter zu tun.</p>
    <p>Wenn nicht, trennen Sie die Verbindung bitte umgehend in Ihrem Kundenkonto und kontaktieren Sie uns:<br>
        <a href="{{ profileUrl }}">{{ profileUrl }}</a></p>
</div>
TWIG,
                'plain' => <<<'TWIG'
{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},

Ihr Kundenkonto bei {{ salesChannel.translated.name }} wurde soeben mit einem {{ providerName }}-Konto verbunden. Sie können sich jetzt mit {{ providerName }} anmelden.

{% if createdAt|default %}Zeitpunkt: {{ createdAt|format_datetime('medium', 'short', locale='de-DE') }}
{% endif %}{% if device|default %}Gerät: {{ device }}
{% endif %}{% if ipAddress|default %}IP-Adresse (gekürzt): {{ ipAddress }}
{% endif %}

Wenn Sie das waren, ist nichts weiter zu tun.

Wenn nicht, trennen Sie die Verbindung bitte umgehend in Ihrem Kundenkonto und kontaktieren Sie uns:
{{ profileUrl }}
TWIG,
            ],
        ];
    }

    /**
     * @return array<'de'|'en', MailTexts>
     */
    public static function connectCode(): array
    {
        return [
            'en' => [
                'typeName' => 'Social login: confirmation code',
                'subject' => 'Your confirmation code for {{ salesChannel.translated.name }}',
                'description' => 'Code to confirm connecting a social login account',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>Hello {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>please enter this code to confirm that you want to connect another way of signing in to your customer account:</p>
    <p style="font-size:24px; font-weight:bold; letter-spacing:4px;">{{ code }}</p>
    <p>The code is valid for {{ expiresInMinutes }} minutes.</p>
    <p>If you did not request this code, you can ignore this e-mail. Nothing will be connected without the code. If you are not logged in to your account yourself right now, please change your password.</p>
</div>
TWIG,
                'plain' => <<<'TWIG'
Hello {{ customer.firstName }} {{ customer.lastName }},

please enter this code to confirm that you want to connect another way of signing in to your customer account:

{{ code }}

The code is valid for {{ expiresInMinutes }} minutes.

If you did not request this code, you can ignore this e-mail. Nothing will be connected without the code. If you are not logged in to your account yourself right now, please change your password.
TWIG,
            ],
            'de' => [
                'typeName' => 'Social Login: Bestätigungscode',
                'subject' => 'Ihr Bestätigungscode für {{ salesChannel.translated.name }}',
                'description' => 'Code zur Bestätigung, wenn ein Social-Login-Konto verbunden wird',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>Hallo {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>bitte geben Sie diesen Code ein, um zu bestätigen, dass Sie eine weitere Anmeldemöglichkeit mit Ihrem Kundenkonto verbinden möchten:</p>
    <p style="font-size:24px; font-weight:bold; letter-spacing:4px;">{{ code }}</p>
    <p>Der Code ist {{ expiresInMinutes }} Minuten gültig.</p>
    <p>Wenn Sie diesen Code nicht angefordert haben, können Sie diese E-Mail ignorieren. Ohne den Code wird nichts verbunden. Wenn Sie gerade nicht selbst in Ihrem Kundenkonto angemeldet sind, ändern Sie bitte Ihr Passwort.</p>
</div>
TWIG,
                'plain' => <<<'TWIG'
Hallo {{ customer.firstName }} {{ customer.lastName }},

bitte geben Sie diesen Code ein, um zu bestätigen, dass Sie eine weitere Anmeldemöglichkeit mit Ihrem Kundenkonto verbinden möchten:

{{ code }}

Der Code ist {{ expiresInMinutes }} Minuten gültig.

Wenn Sie diesen Code nicht angefordert haben, können Sie diese E-Mail ignorieren. Ohne den Code wird nichts verbunden. Wenn Sie gerade nicht selbst in Ihrem Kundenkonto angemeldet sind, ändern Sie bitte Ihr Passwort.
TWIG,
            ],
        ];
    }

    /**
     * @return array<'de'|'en', MailTexts>
     */
    public static function disconnected(): array
    {
        return [
            'en' => [
                'typeName' => 'Social login removed',
                'subject' => 'The sign-in with {{ providerName }} was removed from your account',
                'description' => 'Security notice to the customer when a social login account was removed',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>the sign-in with {{ providerName|e }} was just removed from your customer account at {{ salesChannel.translated.name }}. You can no longer sign in with {{ providerName|e }}.</p>
    <p>
        {% if createdAt|default %}Time: {{ createdAt|format_datetime('medium', 'short', locale='en-GB') }}<br>{% endif %}
        {% if device|default %}Device: {{ device }}<br>{% endif %}
        {% if ipAddress|default %}IP address (shortened): {{ ipAddress }}<br>{% endif %}
    </p>
    <p>If this was you, there is nothing else to do.</p>
    <p>If this was not you, someone else has access to your account. Please change your password right away and contact us:<br>
        <a href="{{ profileUrl }}">{{ profileUrl }}</a></p>
</div>
TWIG,
                'plain' => <<<'TWIG'
{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},

the sign-in with {{ providerName }} was just removed from your customer account at {{ salesChannel.translated.name }}. You can no longer sign in with {{ providerName }}.

{% if createdAt|default %}Time: {{ createdAt|format_datetime('medium', 'short', locale='en-GB') }}
{% endif %}{% if device|default %}Device: {{ device }}
{% endif %}{% if ipAddress|default %}IP address (shortened): {{ ipAddress }}
{% endif %}

If this was you, there is nothing else to do.

If this was not you, someone else has access to your account. Please change your password right away and contact us:
{{ profileUrl }}
TWIG,
            ],
            'de' => [
                'typeName' => 'Social Login entfernt',
                'subject' => 'Anmeldung mit {{ providerName }} aus Ihrem Kundenkonto entfernt',
                'description' => 'Sicherheitshinweis an den Kunden, wenn ein Social-Login-Konto entfernt wurde',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>die Anmeldung mit {{ providerName|e }} wurde soeben aus Ihrem Kundenkonto bei {{ salesChannel.translated.name }} entfernt. Sie können sich nicht mehr mit {{ providerName|e }} anmelden.</p>
    <p>
        {% if createdAt|default %}Zeitpunkt: {{ createdAt|format_datetime('medium', 'short', locale='de-DE') }}<br>{% endif %}
        {% if device|default %}Gerät: {{ device }}<br>{% endif %}
        {% if ipAddress|default %}IP-Adresse (gekürzt): {{ ipAddress }}<br>{% endif %}
    </p>
    <p>Wenn Sie das waren, ist nichts weiter zu tun.</p>
    <p>Wenn nicht, hat jemand anderes Zugriff auf Ihr Kundenkonto. Bitte ändern Sie umgehend Ihr Passwort und kontaktieren Sie uns:<br>
        <a href="{{ profileUrl }}">{{ profileUrl }}</a></p>
</div>
TWIG,
                'plain' => <<<'TWIG'
{{ customer.salutation.letterName }} {{ customer.firstName }} {{ customer.lastName }},

die Anmeldung mit {{ providerName }} wurde soeben aus Ihrem Kundenkonto bei {{ salesChannel.translated.name }} entfernt. Sie können sich nicht mehr mit {{ providerName }} anmelden.

{% if createdAt|default %}Zeitpunkt: {{ createdAt|format_datetime('medium', 'short', locale='de-DE') }}
{% endif %}{% if device|default %}Gerät: {{ device }}
{% endif %}{% if ipAddress|default %}IP-Adresse (gekürzt): {{ ipAddress }}
{% endif %}

Wenn Sie das waren, ist nichts weiter zu tun.

Wenn nicht, hat jemand anderes Zugriff auf Ihr Kundenkonto. Bitte ändern Sie umgehend Ihr Passwort und kontaktieren Sie uns:
{{ profileUrl }}
TWIG,
            ],
        ];
    }
}
