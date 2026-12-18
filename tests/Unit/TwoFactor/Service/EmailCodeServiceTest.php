<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Tests\Unit\TwoFactor\Service;

use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Content\Mail\Service\AbstractMailService;
use Shopware\Core\Content\MailTemplate\MailTemplateCollection;
use Shopware\Core\Content\MailTemplate\MailTemplateDefinition;
use Shopware\Core\Content\MailTemplate\MailTemplateEntity;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\DataAbstractionLayer\Search\EntitySearchResult;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Filter\EqualsFilter;
use Shopware\Core\Framework\RateLimiter\RateLimiter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Mime\Email;
use Tinect\StorefrontLoginMethods\TwoFactor\Service\EmailCodeService;

final class EmailCodeServiceTest extends TestCase
{
    private const CUSTOMER_ID = '0198142d65c072ec9ba3091e0f221a60';

    private const PURPOSE = EmailCodeService::PURPOSE_EMAIL_LOGIN;

    public function testPlaceholderNeverMatches(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $service = $this->createService();

        $service->sendPlaceholder($session, self::PURPOSE);

        static::assertSame('', $service->getPendingCustomerId($session, self::PURPOSE));
        static::assertFalse($service->verify($session, '', '000000', self::PURPOSE));
        static::assertFalse($service->verify($session, '', '', self::PURPOSE));
    }

    public function testPlaceholderLooksLikeSentCode(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $service = $this->createService();

        $service->sendPlaceholder($session, self::PURPOSE);

        static::assertGreaterThan(0, $service->getResendWaitTime($session, '', self::PURPOSE));

        for ($attempt = 0; $attempt < 5; ++$attempt) {
            static::assertSame('', $service->getPendingCustomerId($session, self::PURPOSE));
            $service->verify($session, '', '123456', self::PURPOSE);
        }

        // used up after 5 attempts, like a sent code
        static::assertNull($service->getPendingCustomerId($session, self::PURPOSE));
    }

    public function testSentLoginCodeMatchesOnlyForItsPurpose(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $code = null;
        $service = $this->createService($code);

        static::assertTrue($service->send($session, $this->createCustomer(), $this->createContext(), self::PURPOSE));
        static::assertIsString($code);
        static::assertSame(self::CUSTOMER_ID, $service->getPendingCustomerId($session, self::PURPOSE));

        // the 2FA login code is kept apart
        static::assertNull($service->getPendingCustomerId($session, EmailCodeService::PURPOSE_LOGIN));
        static::assertFalse($service->verify($session, self::CUSTOMER_ID, $code));

        static::assertTrue($service->verify($session, self::CUSTOMER_ID, $code, self::PURPOSE));

        // single use
        static::assertNull($service->getPendingCustomerId($session, self::PURPOSE));
        static::assertFalse($service->verify($session, self::CUSTOMER_ID, $code, self::PURPOSE));
    }

    public function testLoginCodeUsesItsOwnMailTemplate(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $requestedType = null;
        $service = $this->createService(requestedType: $requestedType);

        $service->send($session, $this->createCustomer(), $this->createContext(), self::PURPOSE);

        static::assertSame(EmailCodeService::EMAIL_LOGIN_MAIL_TEMPLATE_TYPE, $requestedType);
    }

    public function testNoPendingCustomerWithoutCode(): void
    {
        $session = new Session(new MockArraySessionStorage());

        static::assertNull($this->createService()->getPendingCustomerId($session, self::PURPOSE));
    }

    private function createService(?string &$code = null, ?string &$requestedType = null): EmailCodeService
    {
        $mailService = static::createStub(AbstractMailService::class);
        $mailService->method('send')->willReturnCallback(static function (array $data, Context $context, array $templateData) use (&$code): Email {
            $code = $templateData['code'];

            return new Email();
        });

        $template = new MailTemplateEntity();
        $template->setId('0198142d65c072ec9ba3091e0f221a61');
        $template->setTranslated(['subject' => 'Code', 'contentHtml' => '{{ code }}', 'contentPlain' => '{{ code }}']);

        /** @var EntityRepository<MailTemplateCollection> $repository */
        $repository = static::createStub(EntityRepository::class);
        $repository->method('search')->willReturnCallback(static function (Criteria $criteria, Context $context) use ($template, &$requestedType): EntitySearchResult {
            foreach ($criteria->getFilters() as $filter) {
                if ($filter instanceof EqualsFilter && $filter->getField() === 'mailTemplateType.technicalName') {
                    $requestedType = $filter->getValue();
                }
            }

            return new EntitySearchResult(MailTemplateDefinition::ENTITY_NAME, 1, new MailTemplateCollection([$template]), null, $criteria, $context);
        });

        return new EmailCodeService(
            $mailService,
            $repository,
            static::createStub(RateLimiter::class),
            new NullLogger(),
            'secret',
            static::createStub(Connection::class),
        );
    }

    private function createCustomer(): CustomerEntity
    {
        $customer = new CustomerEntity();
        $customer->setId(self::CUSTOMER_ID);
        $customer->setEmail('max@example.com');
        $customer->setFirstName('Max');
        $customer->setLastName('Mustermann');

        return $customer;
    }

    private function createContext(): SalesChannelContext
    {
        $context = static::createStub(SalesChannelContext::class);
        $context->method('getSalesChannelId')->willReturn('0198142d65c072ec9ba3091e0f221a5f');
        $context->method('getContext')->willReturn(Context::createDefaultContext());

        return $context;
    }
}
