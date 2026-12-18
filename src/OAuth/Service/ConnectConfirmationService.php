<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Service;

use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Tinect\StorefrontLoginMethods\Login\PasswordConfirmation;
use Tinect\StorefrontLoginMethods\Passkey\Service\PasskeyRepository;
use Tinect\StorefrontLoginMethods\TwoFactor\Service\EmailCodeService;

/**
 * Connecting a social login account can disable the password login of the customer. Done from a hijacked session,
 * it would hand the account to whoever connects their own provider account and lock the customer out. So the
 * customer confirms first: with the password, or with a code sent by e-mail when there is no usable password.
 */
final readonly class ConnectConfirmationService
{
    public const METHOD_PASSWORD = 'password';

    public const METHOD_EMAIL = 'email';

    public function __construct(
        private PasswordConfirmation $passwordConfirmation,
        private EmailCodeService $emailCodeService,
        private PasskeyRepository $passkeyRepository,
        private OAuthPasswordLoginPolicy $passwordLoginPolicy,
    ) {
    }

    /**
     * @return self::METHOD_*
     */
    public function getMethod(CustomerEntity $customer, SalesChannelContext $context): string
    {
        if ($this->passkeyRepository->isPasswordLoginDisabled($customer->getId())
            || $this->passwordLoginPolicy->isPasswordLoginDisabled($customer->getEmail(), $context->getSalesChannelId())
        ) {
            return self::METHOD_EMAIL;
        }

        return self::METHOD_PASSWORD;
    }

    /**
     * @throws RateLimitExceededException
     */
    public function confirmWithPassword(Request $request, CustomerEntity $customer, #[\SensitiveParameter] string $password, SalesChannelContext $context): bool
    {
        return $this->passwordConfirmation->confirm($request, $customer, $password, $context);
    }

    /**
     * @throws RateLimitExceededException when too many codes were sent to this customer recently
     */
    public function sendCode(Request $request, CustomerEntity $customer, SalesChannelContext $context): bool
    {
        return $this->emailCodeService->send($request->getSession(), $customer, $context, EmailCodeService::PURPOSE_OAUTH_CONNECT);
    }

    public function hasPendingCode(Request $request, CustomerEntity $customer): bool
    {
        return $this->emailCodeService->hasPendingCode($request->getSession(), $customer->getId(), EmailCodeService::PURPOSE_OAUTH_CONNECT);
    }

    public function getResendWaitTime(Request $request, CustomerEntity $customer): int
    {
        return $this->emailCodeService->getResendWaitTime($request->getSession(), $customer->getId(), EmailCodeService::PURPOSE_OAUTH_CONNECT);
    }

    public function confirmWithCode(Request $request, CustomerEntity $customer, string $code): bool
    {
        return $this->emailCodeService->verify($request->getSession(), $customer->getId(), $code, EmailCodeService::PURPOSE_OAUTH_CONNECT);
    }
}
