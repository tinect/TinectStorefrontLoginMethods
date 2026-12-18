<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Tests\Unit\OAuth\Service;

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Checkout\Customer\CustomerException;
use Shopware\Core\Checkout\Customer\SalesChannel\AccountService;
use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Shopware\Core\Framework\RateLimiter\RateLimiter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Tinect\StorefrontLoginMethods\Login\PasswordConfirmation;
use Tinect\StorefrontLoginMethods\OAuth\Service\ConnectConfirmationService;
use Tinect\StorefrontLoginMethods\OAuth\Service\EnforcedEmailDomainService;
use Tinect\StorefrontLoginMethods\OAuth\Service\OAuthPasswordLoginPolicy;
use Tinect\StorefrontLoginMethods\Passkey\Service\PasskeyRepository;
use Tinect\StorefrontLoginMethods\TwoFactor\Service\EmailCodeService;

final class ConnectConfirmationServiceTest extends TestCase
{
    private const CUSTOMER_ID = '0198142d65c072ec9ba3091e0f221a60';

    private const SALES_CHANNEL_ID = '0198142d65c072ec9ba3091e0f221a5f';

    public function testAsksForPasswordWhenPasswordLoginWorks(): void
    {
        $service = $this->createService();

        static::assertSame(ConnectConfirmationService::METHOD_PASSWORD, $service->getMethod($this->createCustomer(), $this->createContext()));
    }

    public function testAsksForEmailCodeWhenPasskeysDisabledPasswordLogin(): void
    {
        $passkeyRepository = static::createStub(PasskeyRepository::class);
        $passkeyRepository->method('isPasswordLoginDisabled')->willReturn(true);

        $service = $this->createService(passkeyRepository: $passkeyRepository);

        static::assertSame(ConnectConfirmationService::METHOD_EMAIL, $service->getMethod($this->createCustomer(), $this->createContext()));
    }

    public function testAsksForEmailCodeWhenSocialLoginDisabledPasswordLogin(): void
    {
        $connection = static::createStub(Connection::class);
        $connection->method('fetchAllAssociative')->willReturn([]);
        $connection->method('fetchOne')->willReturn('1');

        $service = $this->createService(connection: $connection);

        static::assertSame(ConnectConfirmationService::METHOD_EMAIL, $service->getMethod($this->createCustomer(), $this->createContext()));
    }

    public function testPasswordConfirmationRejectsWrongPassword(): void
    {
        $accountService = static::createStub(AccountService::class);
        $accountService->method('getCustomerByLogin')->willThrowException(CustomerException::badCredentials());

        $rateLimiter = $this->createMock(RateLimiter::class);
        $rateLimiter->expects(static::once())->method('ensureAccepted')->with(RateLimiter::LOGIN_ROUTE, 'max@example.com-127.0.0.1');
        $rateLimiter->expects(static::never())->method('reset');

        $service = $this->createService(accountService: $accountService, rateLimiter: $rateLimiter);

        static::assertFalse($service->confirmWithPassword($this->createRequest(), $this->createCustomer(), 'wrong', $this->createContext()));
    }

    public function testPasswordConfirmationIsThrottled(): void
    {
        $accountService = $this->createMock(AccountService::class);
        $accountService->expects(static::never())->method('getCustomerByLogin');

        $rateLimiter = static::createStub(RateLimiter::class);
        $rateLimiter->method('ensureAccepted')->willThrowException(new RateLimitExceededException(time() + 30));

        $service = $this->createService(accountService: $accountService, rateLimiter: $rateLimiter);

        $this->expectException(RateLimitExceededException::class);

        $service->confirmWithPassword($this->createRequest(), $this->createCustomer(), 'guess', $this->createContext());
    }

    public function testPasswordConfirmationAcceptsCorrectPasswordAndResetsThrottle(): void
    {
        $accountService = static::createStub(AccountService::class);
        $accountService->method('getCustomerByLogin')->willReturn($this->createCustomer());

        $rateLimiter = $this->createMock(RateLimiter::class);
        $rateLimiter->expects(static::once())->method('reset')->with(RateLimiter::LOGIN_ROUTE, 'max@example.com-127.0.0.1');

        $service = $this->createService(accountService: $accountService, rateLimiter: $rateLimiter);

        static::assertTrue($service->confirmWithPassword($this->createRequest(), $this->createCustomer(), 'secret', $this->createContext()));
    }

    public function testCodeConfirmationUsesOwnPurpose(): void
    {
        $emailCodeService = $this->createMock(EmailCodeService::class);
        $emailCodeService->expects(static::once())
            ->method('verify')
            ->with(static::anything(), self::CUSTOMER_ID, '123456', EmailCodeService::PURPOSE_OAUTH_CONNECT)
            ->willReturn(true);

        $service = $this->createService(emailCodeService: $emailCodeService);

        static::assertTrue($service->confirmWithCode($this->createRequest(), $this->createCustomer(), '123456'));
    }

    private function createService(
        ?AccountService $accountService = null,
        ?RateLimiter $rateLimiter = null,
        ?EmailCodeService $emailCodeService = null,
        ?PasskeyRepository $passkeyRepository = null,
        ?Connection $connection = null,
    ): ConnectConfirmationService {
        if ($connection === null) {
            $connection = static::createStub(Connection::class);
            $connection->method('fetchAllAssociative')->willReturn([]);
            $connection->method('fetchOne')->willReturn(false);
        }

        return new ConnectConfirmationService(
            new PasswordConfirmation(
                $accountService ?? static::createStub(AccountService::class),
                $rateLimiter ?? static::createStub(RateLimiter::class),
            ),
            $emailCodeService ?? static::createStub(EmailCodeService::class),
            $passkeyRepository ?? static::createStub(PasskeyRepository::class),
            new OAuthPasswordLoginPolicy($connection, new EnforcedEmailDomainService($connection)),
        );
    }

    private function createCustomer(): CustomerEntity
    {
        $customer = new CustomerEntity();
        $customer->setId(self::CUSTOMER_ID);
        $customer->setEmail('Max@example.com');
        $customer->setGuest(false);

        return $customer;
    }

    private function createContext(): SalesChannelContext
    {
        $context = static::createStub(SalesChannelContext::class);
        $context->method('getSalesChannelId')->willReturn(self::SALES_CHANNEL_ID);

        return $context;
    }

    private function createRequest(): Request
    {
        $request = new Request(server: ['REMOTE_ADDR' => '127.0.0.1']);
        $request->setSession(new Session(new MockArraySessionStorage()));

        return $request;
    }
}
