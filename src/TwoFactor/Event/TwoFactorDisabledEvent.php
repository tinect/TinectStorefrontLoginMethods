<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\TwoFactor\Event;

use Tinect\StorefrontLoginMethods\Login\Event\AbstractAccountNoticeEvent;

/**
 * Flow event to notify the customer when they turned off two-factor authentication in their profile.
 * Not dispatched when the administration removes it.
 */
class TwoFactorDisabledEvent extends AbstractAccountNoticeEvent
{
    final public const EVENT_NAME = 'tinect_login.2fa.disabled';

    public function getName(): string
    {
        return self::EVENT_NAME;
    }
}
