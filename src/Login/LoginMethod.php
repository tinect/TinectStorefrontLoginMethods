<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Login;

use Symfony\Component\HttpFoundation\Request;

/**
 * Marks the request of a login without password, so the 2FA can tell how the customer logged in.
 * Set right before AccountService::loginById(), which dispatches the CustomerLoginEvent.
 */
enum LoginMethod: string
{
    case Passkey = 'passkey';
    case OAuth = 'oauth';
    case EmailCode = 'email_code';

    private const ATTRIBUTE = 'tinect_login.method';

    public function mark(Request $request): void
    {
        $request->attributes->set(self::ATTRIBUTE, $this->value);
    }

    public static function fromRequest(Request $request): ?self
    {
        $value = $request->attributes->get(self::ATTRIBUTE);

        return \is_string($value) ? self::tryFrom($value) : null;
    }
}
