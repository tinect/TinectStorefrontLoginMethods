<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Login;

use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Checkout\Customer\CustomerException;
use Shopware\Core\Checkout\Customer\SalesChannel\AccountService;
use Shopware\Core\Framework\RateLimiter\Exception\RateLimitExceededException;
use Shopware\Core\Framework\RateLimiter\RateLimiter;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;

/**
 * Checks the password of the logged-in customer before a sensitive change.
 * AccountService::getCustomerByLogin() has no throttle of its own, it lives in the LoginRoute. Without it, a hijacked
 * session could guess the password here as often as it likes, so the attempts share core's login throttle.
 */
final readonly class PasswordConfirmation
{
    public function __construct(
        private AccountService $accountService,
        private RateLimiter $rateLimiter,
    ) {
    }

    /**
     * @throws RateLimitExceededException
     */
    public function confirm(Request $request, CustomerEntity $customer, #[\SensitiveParameter] string $password, SalesChannelContext $context): bool
    {
        $rateLimitKey = strtolower($customer->getEmail()) . '-' . $request->getClientIp();
        $this->rateLimiter->ensureAccepted(RateLimiter::LOGIN_ROUTE, $rateLimitKey);

        try {
            $confirmed = $this->accountService->getCustomerByLogin($customer->getEmail(), $password, $context)->getId() === $customer->getId();
        } catch (CustomerException) {
            return false;
        }

        if ($confirmed) {
            $this->rateLimiter->reset(RateLimiter::LOGIN_ROUTE, $rateLimitKey);
        }

        return $confirmed;
    }
}
