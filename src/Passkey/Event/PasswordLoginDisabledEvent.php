<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Passkey\Event;

class PasswordLoginDisabledEvent extends AbstractPasswordLoginEvent
{
    final public const EVENT_NAME = 'tinect_login.password_login.disabled';

    public function getName(): string
    {
        return self::EVENT_NAME;
    }
}
