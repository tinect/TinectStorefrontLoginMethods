<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Tests\Unit\TwoFactor\Subscriber;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Checkout\Customer\Event\CustomerLoginEvent;
use Shopware\Core\SalesChannelRequest;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Core\Test\Stub\SystemConfigService\StaticSystemConfigService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\RouterInterface;
use Tinect\StorefrontLoginMethods\Login\LoginMethod;
use Tinect\StorefrontLoginMethods\TwoFactor\Service\ConfigurationService;
use Tinect\StorefrontLoginMethods\TwoFactor\Service\CustomerMethodResolver;
use Tinect\StorefrontLoginMethods\TwoFactor\Service\EmailCodeService;
use Tinect\StorefrontLoginMethods\TwoFactor\Service\TrustedDeviceService;
use Tinect\StorefrontLoginMethods\TwoFactor\Subscriber\CustomerLoginSubscriber;
use Tinect\StorefrontLoginMethods\TwoFactor\TwoFactorAuthException;

final class CustomerLoginSubscriberTest extends TestCase
{
    private const SALES_CHANNEL_ID = '0198142d65c072ec9ba3091e0f221a5f';

    /**
     * @return iterable<string, array{LoginMethod|null, array<string, bool>, bool}>
     */
    public static function loginProvider(): iterable
    {
        yield 'password login asks' => [null, [], true];
        yield 'passkey skips by default' => [LoginMethod::Passkey, [], false];
        yield 'social login skips by default' => [LoginMethod::OAuth, [], false];
        yield 'passkey skips when on' => [LoginMethod::Passkey, ['twoFactorSkipAfterPasskey' => true], false];
        yield 'passkey asks when off' => [LoginMethod::Passkey, ['twoFactorSkipAfterPasskey' => false], true];
        yield 'social login asks when off' => [LoginMethod::OAuth, ['twoFactorSkipAfterOAuth' => false], true];
        yield 'social login option does not affect passkey' => [LoginMethod::Passkey, ['twoFactorSkipAfterOAuth' => false], false];
        yield 'passkey option does not affect social login' => [LoginMethod::OAuth, ['twoFactorSkipAfterPasskey' => false], false];
    }

    /**
     * @param array<string, bool> $config
     */
    #[DataProvider('loginProvider')]
    public function testAsksForSecondFactorDependingOnLoginMethod(?LoginMethod $method, array $config, bool $asks): void
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        $method?->mark($request);

        $this->login($request, $config);

        static::assertSame($asks, $request->getSession()->has(CustomerLoginSubscriber::SESSION_NAME));
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function emailCodeLoginProvider(): iterable
    {
        yield 'app asks' => [CustomerMethodResolver::METHOD_TOTP, true];
        yield 'codes by e-mail skip' => [CustomerMethodResolver::METHOD_EMAIL, false];
    }

    #[DataProvider('emailCodeLoginProvider')]
    public function testLoginWithCodeByEmailAsksOnlyForOtherSecondFactor(string $method, bool $asks): void
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        LoginMethod::EmailCode->mark($request);

        $this->login($request, ['twoFactorSkipAfterPasskey' => true, 'twoFactorSkipAfterOAuth' => true], method: $method);

        static::assertSame($asks, $request->getSession()->has(CustomerLoginSubscriber::SESSION_NAME));
    }

    public function testPasswordLoginAsksForCodeByEmail(): void
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));

        $this->login($request, [], method: CustomerMethodResolver::METHOD_EMAIL);

        static::assertTrue($request->getSession()->has(CustomerLoginSubscriber::SESSION_NAME));
    }

    public function testSkipOptionIsReadPerSalesChannel(): void
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        LoginMethod::Passkey->mark($request);

        $this->login($request, [self::SALES_CHANNEL_ID => ['TinectStorefrontLoginMethods.config.twoFactorSkipAfterPasskey' => false]], prefixed: true);

        static::assertTrue($request->getSession()->has(CustomerLoginSubscriber::SESSION_NAME));
    }

    public function testBlocksStoreApiRequestResumingSessionWithPendingVerification(): void
    {
        $request = $this->createStoreApiRequest(pending: true, contextSource: 'session');

        $controller = $this->dispatchController($request);

        try {
            $controller();
            static::fail('The Store API request must be rejected while the second factor is pending.');
        } catch (TwoFactorAuthException $exception) {
            static::assertSame(TwoFactorAuthException::VERIFICATION_PENDING, $exception->getErrorCode());
            static::assertSame(Response::HTTP_FORBIDDEN, $exception->getStatusCode());
        }
    }

    public function testAllowsStoreApiRequestResumingSessionWithoutPendingVerification(): void
    {
        $request = $this->createStoreApiRequest(pending: false, contextSource: 'session');

        static::assertSame($this->originalController(), $this->dispatchController($request));
    }

    public function testAllowsStoreApiRequestWithExplicitContextToken(): void
    {
        $request = $this->createStoreApiRequest(pending: true, contextSource: null);

        static::assertSame($this->originalController(), $this->dispatchController($request));
    }

    public function testRedirectsStorefrontNavigationWithPendingVerification(): void
    {
        $request = new Request(server: ['HTTP_SEC_FETCH_DEST' => 'document']);
        $request->attributes->set(SalesChannelRequest::ATTRIBUTE_IS_SALES_CHANNEL_REQUEST, true);
        $request->setSession(new Session(new MockArraySessionStorage()));
        $request->getSession()->set(CustomerLoginSubscriber::SESSION_NAME, true);

        $response = ($this->dispatchController($request))();

        static::assertInstanceOf(Response::class, $response);
        static::assertTrue($response->isRedirect('/tinect-2fa/verification'));
    }

    private function createStoreApiRequest(bool $pending, ?string $contextSource): Request
    {
        $session = new Session(new MockArraySessionStorage());
        if ($pending) {
            $session->set(CustomerLoginSubscriber::SESSION_NAME, true);
        }

        $request = new Request(cookies: [$session->getName() => $session->getId()]);
        if ($contextSource !== null) {
            $request->headers->set('sw-context-source', $contextSource);
        }
        $request->setSession($session);

        return $request;
    }

    private function dispatchController(Request $request): callable
    {
        $router = static::createStub(RouterInterface::class);
        $router->method('generate')->willReturn('/tinect-2fa/verification');

        $subscriber = new CustomerLoginSubscriber(
            new RequestStack(),
            $router,
            static::createStub(CustomerMethodResolver::class),
            static::createStub(TrustedDeviceService::class),
            static::createStub(EmailCodeService::class),
            new ConfigurationService(new StaticSystemConfigService([])),
        );

        $event = new ControllerEvent(
            static::createStub(HttpKernelInterface::class),
            $this->originalController(),
            $request,
            HttpKernelInterface::MAIN_REQUEST
        );

        $subscriber->onController($event);

        return $event->getController();
    }

    private function originalController(): callable
    {
        static $controller;

        return $controller ??= static fn (): Response => new Response('original');
    }

    /**
     * @param array<string, mixed> $config
     */
    private function login(Request $request, array $config, bool $prefixed = false, string $method = CustomerMethodResolver::METHOD_TOTP): void
    {
        if (!$prefixed) {
            $prefixedConfig = [];
            foreach ($config as $key => $value) {
                $prefixedConfig[ConfigurationService::CONFIGURATION_KEY . $key] = $value;
            }
            $config = $prefixedConfig;
        }

        $requestStack = new RequestStack();
        $requestStack->push($request);

        $methodResolver = static::createStub(CustomerMethodResolver::class);
        $methodResolver->method('resolve')->willReturn($method);

        $subscriber = new CustomerLoginSubscriber(
            $requestStack,
            static::createStub(RouterInterface::class),
            $methodResolver,
            static::createStub(TrustedDeviceService::class),
            static::createStub(EmailCodeService::class),
            new ConfigurationService(new StaticSystemConfigService($config)),
        );

        $customer = new CustomerEntity();
        $customer->setId('0198142d65c072ec9ba3091e0f221a60');
        $customer->setEmail('max@example.com');
        $customer->setGuest(false);

        $context = static::createStub(SalesChannelContext::class);
        $context->method('getSalesChannelId')->willReturn(self::SALES_CHANNEL_ID);
        $context->method('getImitatingUserId')->willReturn(null);

        $subscriber->onCustomerLoginEvent(new CustomerLoginEvent($context, $customer, 'token'));
    }
}
