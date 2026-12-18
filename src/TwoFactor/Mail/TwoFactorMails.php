<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\TwoFactor\Mail;

use Tinect\StorefrontLoginMethods\TwoFactor\Service\EmailCodeService;

/**
 * Id and default texts of the mail with the login code. It is sent directly, not by a flow.
 *
 * @phpstan-import-type MailTexts from \Tinect\StorefrontLoginMethods\Login\Mail\MailFlowInstaller
 */
final class TwoFactorMails
{
    final public const EMAIL_CODE_TYPE = EmailCodeService::MAIL_TEMPLATE_TYPE;

    final public const EMAIL_CODE_TYPE_ID = '9d9ce6cde95945e2945c112c07e5a185';

    final public const EMAIL_CODE_TEMPLATE_ID = 'f3c113fd97704cf2adb0e4bc9fc9fd5f';

    final public const TYPE_IDS = [
        self::EMAIL_CODE_TYPE_ID,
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
}
