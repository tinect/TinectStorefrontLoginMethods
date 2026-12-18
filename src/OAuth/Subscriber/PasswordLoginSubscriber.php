<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Subscriber;

use Shopware\Core\Checkout\Customer\CustomerException;
use Shopware\Core\Checkout\Customer\Event\CustomerBeforeLoginEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Tinect\StorefrontLoginMethods\OAuth\Service\CustomerResolver;
use Tinect\StorefrontLoginMethods\OAuth\Service\OAuthPasswordLoginPolicy;

final readonly class PasswordLoginSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private OAuthPasswordLoginPolicy $passwordLoginPolicy,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            CustomerBeforeLoginEvent::class => 'onBeforeLogin',
        ];
    }

    public function onBeforeLogin(CustomerBeforeLoginEvent $event): void
    {
        if ($event->getContext()->hasState(CustomerResolver::STATE)) {
            return;
        }

        if ($this->passwordLoginPolicy->isPasswordLoginDisabled($event->getEmail(), $event->getSalesChannelContext()->getSalesChannelId())) {
            throw CustomerException::badCredentials();
        }
    }
}
