<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Subscriber;

use Shopware\Core\Checkout\Customer\CustomerCollection;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Tinect\StorefrontLoginMethods\Login\AccountNoticeDetailsFactory;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthAccountConnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthAccountDisconnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthCustomerConnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthCustomerDisconnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Service\ClientLoader;

/**
 * Notifies the customer via flow (mail), so a social login account connected or removed by someone else does not go
 * unnoticed.
 */
final readonly class OAuthAccountNoticeSubscriber implements EventSubscriberInterface
{
    /**
     * @param EntityRepository<CustomerCollection> $customerRepository
     */
    public function __construct(
        private EntityRepository $customerRepository,
        private ClientLoader $clientLoader,
        private EventDispatcherInterface $eventDispatcher,
        private AccountNoticeDetailsFactory $detailsFactory,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            OAuthCustomerConnectedEvent::class => 'onConnected',
            OAuthCustomerDisconnectedEvent::class => 'onDisconnected',
        ];
    }

    public function onConnected(OAuthCustomerConnectedEvent $event): void
    {
        $context = $event->salesChannelContext;
        $customer = $this->loadCustomer($event->customerId, $context);
        if ($customer === null) {
            return;
        }

        $this->eventDispatcher->dispatch(new OAuthAccountConnectedEvent(
            $context,
            $customer,
            $this->getProviderName($event->clientId, $context),
            $this->detailsFactory->create()
        ));
    }

    public function onDisconnected(OAuthCustomerDisconnectedEvent $event): void
    {
        $context = $event->salesChannelContext;
        $customer = $this->loadCustomer($event->customerId, $context);
        if ($customer === null) {
            return;
        }

        $this->eventDispatcher->dispatch(new OAuthAccountDisconnectedEvent(
            $context,
            $customer,
            $this->getProviderName($event->clientId, $context),
            $this->detailsFactory->create()
        ));
    }

    private function loadCustomer(string $customerId, SalesChannelContext $context): ?CustomerEntity
    {
        return $this->customerRepository->search(
            (new Criteria([$customerId]))->addAssociation('salutation'),
            $context->getContext()
        )->getEntities()->first();
    }

    /**
     * Also for an inactive provider, as its connection can still be removed
     */
    private function getProviderName(string $clientId, SalesChannelContext $context): string
    {
        return $this->clientLoader->getEntity($clientId, $context->getContext(), activeOnly: false)->name;
    }
}
