<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Tests\Unit\OAuth\Subscriber;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\CustomerCollection;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Tinect\StorefrontLoginMethods\Login\AccountNoticeDetailsFactory;
use Tinect\StorefrontLoginMethods\OAuth\Contract\ClientFactory;
use Tinect\StorefrontLoginMethods\OAuth\Contract\ClientProviderRepositoryContract;
use Tinect\StorefrontLoginMethods\OAuth\Contract\User;
use Tinect\StorefrontLoginMethods\OAuth\Database\OAuthClientCollection;
use Tinect\StorefrontLoginMethods\OAuth\Database\OAuthClientEntity;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthAccountConnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthAccountDisconnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthCustomerConnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthCustomerDisconnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Service\ClientLoader;
use Tinect\StorefrontLoginMethods\OAuth\Subscriber\OAuthAccountNoticeSubscriber;
use Tinect\StorefrontLoginMethods\Passkey\Service\DeviceDescriber;

final class OAuthAccountNoticeSubscriberTest extends TestCase
{
    private const CLIENT_ID = '0198c1a1d7aa7d55b3b3c1a1d7aa7d55';

    private const CUSTOMER_ID = '0198c1a1d7aa7d55b3b3c1a1d7aa7d57';

    public function testConnectedNotifiesWithProviderAndShortenedIp(): void
    {
        $dispatched = [];
        $subscriber = $this->createSubscriber($dispatched, customerFound: true);

        $subscriber->onConnected(new OAuthCustomerConnectedEvent(self::CUSTOMER_ID, self::CLIENT_ID, new User(), $this->createContext()));

        static::assertCount(1, $dispatched);
        static::assertInstanceOf(OAuthAccountConnectedEvent::class, $dispatched[0]);
        static::assertSame('GitHub', $dispatched[0]->getValues()['providerName']);
        static::assertSame('203.0.113.0', $dispatched[0]->getValues()['ipAddress']);
        static::assertSame('https://shop.example/account/profile', $dispatched[0]->getValues()['profileUrl']);
    }

    public function testDisconnectedNotifies(): void
    {
        $dispatched = [];
        $subscriber = $this->createSubscriber($dispatched, customerFound: true);

        $subscriber->onDisconnected(new OAuthCustomerDisconnectedEvent(self::CUSTOMER_ID, self::CLIENT_ID, $this->createContext()));

        static::assertCount(1, $dispatched);
        static::assertInstanceOf(OAuthAccountDisconnectedEvent::class, $dispatched[0]);
        static::assertSame('tinect_login.oauth.disconnected', $dispatched[0]->getName());
        static::assertSame('GitHub', $dispatched[0]->getValues()['providerName']);
    }

    public function testUnknownCustomerIsNotNotified(): void
    {
        $dispatched = [];
        $subscriber = $this->createSubscriber($dispatched, customerFound: false);

        $subscriber->onDisconnected(new OAuthCustomerDisconnectedEvent(self::CUSTOMER_ID, self::CLIENT_ID, $this->createContext()));

        static::assertSame([], $dispatched);
    }

    private function createContext(): SalesChannelContext
    {
        $context = static::createStub(SalesChannelContext::class);
        $context->method('getContext')->willReturn(Context::createDefaultContext());

        return $context;
    }

    /**
     * @param list<object> $dispatched
     */
    private function createSubscriber(array &$dispatched, bool $customerFound): OAuthAccountNoticeSubscriber
    {
        $customer = new CustomerEntity();
        $customer->setId(self::CUSTOMER_ID);

        $customerResult = static::createStub(EntitySearchResult::class);
        $customerResult->method('getEntities')->willReturn(new CustomerCollection($customerFound ? [$customer] : []));
        $customerRepository = static::createStub(EntityRepository::class);
        $customerRepository->method('search')->willReturn($customerResult);

        $client = new OAuthClientEntity();
        $client->id = self::CLIENT_ID;
        $client->name = 'GitHub';
        $client->setUniqueIdentifier(self::CLIENT_ID);
        $clientResult = static::createStub(EntitySearchResult::class);
        $clientResult->method('getEntities')->willReturn(new OAuthClientCollection([$client]));
        $clientRepository = static::createStub(EntityRepository::class);
        $clientRepository->method('search')->willReturnCallback(static function (Criteria $criteria) use ($clientResult): EntitySearchResult {
            // a provider turned off afterwards still has a name in the mail
            static::assertSame([], $criteria->getFilters());

            return $clientResult;
        });

        $eventDispatcher = static::createStub(EventDispatcherInterface::class);
        $eventDispatcher->method('dispatch')->willReturnCallback(static function (object $event) use (&$dispatched): object {
            $dispatched[] = $event;

            return $event;
        });

        $requestStack = new RequestStack();
        $requestStack->push(new Request(server: ['REMOTE_ADDR' => '203.0.113.42', 'HTTP_USER_AGENT' => 'Mozilla/5.0']));

        $urlGenerator = static::createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('https://shop.example/account/profile');

        return new OAuthAccountNoticeSubscriber(
            $customerRepository,
            new ClientLoader($clientRepository, new ClientFactory(new ClientProviderRepositoryContract([]))),
            $eventDispatcher,
            new AccountNoticeDetailsFactory($requestStack, $urlGenerator, new DeviceDescriber()),
        );
    }
}
