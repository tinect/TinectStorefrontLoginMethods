<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Login\Subscriber;

use Shopware\Core\Framework\Event\BusinessEventCollector;
use Shopware\Core\Framework\Event\BusinessEventCollectorEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthAccountConnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthAccountDisconnectedEvent;
use Tinect\StorefrontLoginMethods\Passkey\Event\PasskeyAddedEvent;
use Tinect\StorefrontLoginMethods\Passkey\Event\PasswordLoginDisabledEvent;
use Tinect\StorefrontLoginMethods\Passkey\Event\PasswordLoginEnabledEvent;
use Tinect\StorefrontLoginMethods\TwoFactor\Event\TwoFactorDisabledEvent;

readonly class BusinessEventCollectorSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private BusinessEventCollector $businessEventCollector,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            BusinessEventCollectorEvent::NAME => 'onCollect',
        ];
    }

    public function onCollect(BusinessEventCollectorEvent $event): void
    {
        foreach ([
            PasskeyAddedEvent::class,
            OAuthAccountConnectedEvent::class,
            OAuthAccountDisconnectedEvent::class,
            TwoFactorDisabledEvent::class,
            PasswordLoginDisabledEvent::class,
            PasswordLoginEnabledEvent::class,
        ] as $class) {
            $definition = $this->businessEventCollector->define($class);

            if ($definition !== null) {
                $event->getCollection()->set($definition->getName(), $definition);
            }
        }
    }
}
