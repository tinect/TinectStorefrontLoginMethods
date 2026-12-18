<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\EmailCode\Service;

use Shopware\Core\Checkout\Customer\CustomerCollection;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Checkout\Customer\Exception\CustomerNotFoundException;
use Shopware\Core\Checkout\Customer\SalesChannel\AccountService;
use Shopware\Core\Checkout\Customer\Service\EmailIdnConverter;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Tinect\StorefrontLoginMethods\OAuth\Service\OAuthPasswordLoginPolicy;
use Tinect\StorefrontLoginMethods\Passkey\Service\PasskeyRepository;
use Tinect\StorefrontLoginMethods\TwoFactor\Service\ConfigurationService;

/**
 * Decides who may log in with a code by e-mail. The code replaces the password, so customers who turned off
 * their password login (for their passkeys or a social login) get no code: otherwise access to the mailbox
 * would be enough to log in, without any notice to the customer.
 */
readonly class EmailCodeLoginPolicy
{
    /**
     * @param EntityRepository<CustomerCollection> $customerRepository
     */
    public function __construct(
        private ConfigurationService $configurationService,
        private AccountService $accountService,
        #[Autowire(service: 'customer.repository')]
        private EntityRepository $customerRepository,
        private PasskeyRepository $passkeyRepository,
        private OAuthPasswordLoginPolicy $oauthPasswordLoginPolicy,
    ) {
    }

    public function isEnabled(SalesChannelContext $context): bool
    {
        return $this->configurationService->isEmailCodeLoginEnabled($context->getSalesChannelId());
    }

    /**
     * The customer with this e-mail address, if they may get a login code. Same rules as the password login:
     * active, no guest, assigned to this sales channel, registration confirmed.
     */
    public function findCustomerByEmail(string $email, SalesChannelContext $context): ?CustomerEntity
    {
        // customers are stored with the punycode domain
        $email = EmailIdnConverter::encode(trim($email));

        try {
            $customer = $this->accountService->getCustomerByEmail($email, $context);
        } catch (CustomerNotFoundException) {
            return null;
        }

        return $this->isAllowed($customer, $context) ? $customer : null;
    }

    /**
     * Checked again right before the login, the customer may have changed in the meantime.
     */
    public function findCustomerById(string $customerId, SalesChannelContext $context): ?CustomerEntity
    {
        if (!Uuid::isValid($customerId)) {
            return null;
        }

        $customer = $this->customerRepository->search(new Criteria([$customerId]), $context->getContext())->getEntities()->first();
        if ($customer === null
            || !$customer->getActive()
            || $customer->getGuest()
            || ($customer->getBoundSalesChannelId() !== null && $customer->getBoundSalesChannelId() !== $context->getSalesChannelId())
        ) {
            return null;
        }

        return $this->isAllowed($customer, $context) ? $customer : null;
    }

    private function isAllowed(CustomerEntity $customer, SalesChannelContext $context): bool
    {
        if ($customer->getDoubleOptInRegistration() && $customer->getDoubleOptInConfirmDate() === null) {
            return false;
        }

        return !$this->passkeyRepository->isPasswordLoginDisabled($customer->getId())
            && !$this->oauthPasswordLoginPolicy->isPasswordLoginDisabled($customer->getEmail(), $context->getSalesChannelId());
    }
}
