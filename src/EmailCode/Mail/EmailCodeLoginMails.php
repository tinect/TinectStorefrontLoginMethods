<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\EmailCode\Mail;

use Tinect\StorefrontLoginMethods\TwoFactor\Service\EmailCodeService;

/**
 * Ids and default texts of the login code mail. It is sent directly by EmailCodeService, not by a flow.
 *
 * @phpstan-import-type MailTexts from \Tinect\StorefrontLoginMethods\Login\Mail\MailFlowInstaller
 */
final class EmailCodeLoginMails
{
    final public const CODE_TYPE = EmailCodeService::EMAIL_LOGIN_MAIL_TEMPLATE_TYPE;

    final public const CODE_TYPE_ID = '2472cdaf76de41a2840331a39e6fe648';

    final public const CODE_TEMPLATE_ID = '481b3d53ab044e0b8eec8fbfe2f4b575';

    final public const FLOW_IDS = [];

    final public const TYPE_IDS = [
        self::CODE_TYPE_ID,
    ];

    /**
     * @return array<'de'|'en', MailTexts>
     */
    public static function code(): array
    {
        return [
            'en' => [
                'typeName' => 'Login with code by e-mail',
                'subject' => 'Your login code for {{ salesChannel.translated.name }}',
                'description' => 'Code for the login without password',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>Hello {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>you asked to log in to {{ salesChannel.translated.name }} without your password. Your login code is:</p>
    <p style="font-size:24px; font-weight:bold; letter-spacing:4px;">{{ code }}</p>
    <p>The code is valid for {{ expiresInMinutes }} minutes. Please enter it in the same browser in which you asked for it.</p>
    <p>If you did not ask for a code, you can ignore this e-mail. Nobody can log in to your account without the code.</p>
</div>
TWIG,
                'plain' => <<<'TWIG'
Hello {{ customer.firstName }} {{ customer.lastName }},

you asked to log in to {{ salesChannel.translated.name }} without your password. Your login code is: {{ code }}

The code is valid for {{ expiresInMinutes }} minutes. Please enter it in the same browser in which you asked for it.

If you did not ask for a code, you can ignore this e-mail. Nobody can log in to your account without the code.
TWIG,
            ],
            'de' => [
                'typeName' => 'Anmeldung mit Code per E-Mail',
                'subject' => 'Ihr Anmeldecode für {{ salesChannel.translated.name }}',
                'description' => 'Code für die Anmeldung ohne Passwort',
                'html' => <<<'TWIG'
<div style="font-family:arial; font-size:12px;">
    <p>Hallo {{ customer.firstName }} {{ customer.lastName }},</p>
    <p>Sie möchten sich ohne Passwort bei {{ salesChannel.translated.name }} anmelden. Ihr Anmeldecode lautet:</p>
    <p style="font-size:24px; font-weight:bold; letter-spacing:4px;">{{ code }}</p>
    <p>Der Code ist {{ expiresInMinutes }} Minuten gültig. Bitte geben Sie ihn in demselben Browser ein, in dem Sie ihn angefordert haben.</p>
    <p>Falls Sie keinen Code angefordert haben, können Sie diese E-Mail ignorieren. Ohne den Code kann sich niemand in Ihrem Kundenkonto anmelden.</p>
</div>
TWIG,
                'plain' => <<<'TWIG'
Hallo {{ customer.firstName }} {{ customer.lastName }},

Sie möchten sich ohne Passwort bei {{ salesChannel.translated.name }} anmelden. Ihr Anmeldecode lautet: {{ code }}

Der Code ist {{ expiresInMinutes }} Minuten gültig. Bitte geben Sie ihn in demselben Browser ein, in dem Sie ihn angefordert haben.

Falls Sie keinen Code angefordert haben, können Sie diese E-Mail ignorieren. Ohne den Code kann sich niemand in Ihrem Kundenkonto anmelden.
TWIG,
            ],
        ];
    }
}
