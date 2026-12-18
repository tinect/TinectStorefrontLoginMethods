<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Passkey\Subscriber;

use Shopware\Core\Framework\Struct\ArrayStruct;
use Shopware\Storefront\Page\Account\Login\AccountLoginPageLoadedEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Right after a logout the browser would offer the passkey again through the conditional login (autofill),
 * so the login page the logout redirects to skips it once. The passkey button keeps working.
 */
readonly class LogoutConditionalLoginSubscriber implements EventSubscriberInterface
{
    public const SESSION_KEY = 'tinectPasskeysLoggedOut';
    public const PAGE_EXTENSION = 'tinectPasskeysLogin';

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => 'onResponse',
            AccountLoginPageLoadedEvent::class => 'onLoginPageLoaded',
        ];
    }

    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();

        if (
            !$event->isMainRequest()
            || $request->attributes->get('_route') !== 'frontend.account.logout.page'
            || !$event->getResponse() instanceof RedirectResponse
            || !$request->hasSession()
        ) {
            return;
        }

        // the session is the one after the logout, as the logout may have invalidated the previous one
        $request->getSession()->set(self::SESSION_KEY, true);
    }

    public function onLoginPageLoaded(AccountLoginPageLoadedEvent $event): void
    {
        $request = $event->getRequest();

        if (!$request->hasSession() || !$request->getSession()->remove(self::SESSION_KEY)) {
            return;
        }

        $event->getPage()->addExtension(self::PAGE_EXTENSION, new ArrayStruct(['skipConditional' => true]));
    }
}
