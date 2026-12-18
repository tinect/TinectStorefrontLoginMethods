<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Service;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Shopware\Core\Checkout\Customer\CustomerCollection;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Checkout\Customer\Event\CustomerRegisterEvent;
use Shopware\Core\Checkout\Customer\SalesChannel\AbstractRegisterRoute;
use Shopware\Core\Checkout\Customer\SalesChannel\AccountService;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\DataAbstractionLayer\Search\Criteria;
use Shopware\Core\Framework\Util\Random;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\Framework\Validation\DataBag\DataBag;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SalesChannel\Context\SalesChannelContextPersister;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Framework\Routing\RequestTransformer;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Tinect\StorefrontLoginMethods\Login\LoginMethod;
use Tinect\StorefrontLoginMethods\OAuth\Contract\User;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthCustomerConnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthCustomerDisconnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthCustomerEmailUpdateConflictEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthCustomerEmailUpdatedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthCustomerRegisteredEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthCustomerRegistrationEvent;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthCustomerResolveEvent;
use Tinect\StorefrontLoginMethods\OAuth\Exception\OAuthAccountAlreadyConnectedException;
use Tinect\StorefrontLoginMethods\OAuth\Exception\OAuthEmailAlreadyRegisteredException;
use Tinect\StorefrontLoginMethods\OAuth\Exception\OAuthEmailConfirmationRequiredException;
use Tinect\StorefrontLoginMethods\OAuth\Exception\OAuthEmailMismatchException;
use Tinect\StorefrontLoginMethods\OAuth\Exception\OAuthEnforcedProviderException;
use Tinect\StorefrontLoginMethods\OAuth\Exception\OAuthNoAccountFoundException;

final readonly class CustomerResolver
{
    public const STATE = 'oauth2_storefront_login_resolving_customer';
    public const STATE_DEFER_COMPLETION = 'oauth2_storefront_login_defer_completion';
    public const STATE_VERIFIED_EMAIL = 'oauth2_storefront_login_verified_email';

    /**
     * @param EntityRepository<CustomerCollection> $customerRepository
     */
    public function __construct(
        private Connection $connection,
        private AccountService $accountService,
        private AbstractRegisterRoute $registerRoute,
        private RequestStack $requestStack,
        private EventDispatcherInterface $eventDispatcher,
        private EntityRepository $customerRepository,
        private EnforcedEmailDomainService $enforcedEmailDomains,
        private SalesChannelContextPersister $contextPersister,
    ) {
    }

    public function resolve(User $user, string $clientId, string $providerName, SalesChannelContext $context, bool $allowRegistration = true, bool $trustEmail = false, bool $updateEmailOnLogin = false, bool $disablePasswordLogin = false): void
    {
        $context->addState(self::STATE);

        $this->assertClientAllowedForEmail($clientId, $user->primaryEmail);

        // 1. Existing OAuth key mapping → direct login
        //    When trustEmail is enabled, the email from the provider must also
        //    match the customer the key is mapped to.
        $customerId = null;
        if ($trustEmail) {
            $customerId = $this->findActiveCustomerIdByKeyAndEmail($clientId, $user->primaryKey, $user->emails, $context->getSalesChannelId());
        }

        if ($customerId === null) {
            $customerId = $this->findActiveCustomerIdByKey($clientId, $user->primaryKey, $context->getSalesChannelId());

            if ($customerId !== null && $trustEmail) {
                // If we found a customer just by key but trustEmail is enabled, we need to throw mismatch exception
                throw new OAuthEmailMismatchException();
            }
        }

        if ($customerId !== null) {
            $enforced = $this->assertClientAllowedForCustomer($clientId, $customerId);

            if ($updateEmailOnLogin && $user->isEmailVerified($user->primaryEmail)) {
                $this->updateCustomerEmail($customerId, $clientId, $user->primaryEmail, $context);
            }

            $this->randomizePasswordIfNeeded($customerId, $enforced, $context);
            $this->loginCustomer($customerId, $context);

            return;
        }

        $resolution = new OAuthCustomerResolveEvent($user, $clientId, $context);
        $this->eventDispatcher->dispatch($resolution);

        // 2. Existing customer with matching email → link and login
        $existingCustomerId = $this->findActiveCustomerIdByEmail($user->verifiedEmails, $context->getSalesChannelId());

        if ($existingCustomerId !== null) {
            $enforced = $this->assertClientAllowedForCustomer($clientId, $existingCustomerId);

            if (!$resolution->allowEmailLinking) {
                throw new OAuthEmailAlreadyRegisteredException();
            }

            $linked = $this->storeCustomerKey($existingCustomerId, $clientId, $user->primaryKey);
            $this->randomizePasswordIfNeeded($existingCustomerId, $disablePasswordLogin || $enforced, $context);

            if ($linked) {
                // Whoever created the account with this e-mail address before may still be logged in. The provider
                // just proved who owns the address, so every other session of the account ends. The current request
                // is not logged in as this customer yet, so nothing has to be preserved.
                $this->contextPersister->revokeAllCustomerTokens($existingCustomerId);

                // linking by e-mail connects the account as well, so the customer is notified the same way
                $this->eventDispatcher->dispatch(new OAuthCustomerConnectedEvent($existingCustomerId, $clientId, $user, $context));
            }

            $this->loginCustomer($existingCustomerId, $context);

            return;
        }

        // 3. No customer yet → register only if allowed
        if (!$allowRegistration) {
            throw new OAuthNoAccountFoundException($providerName);
        }

        $newCustomerId = $this->registerNewCustomer($user, $clientId, $context);
        $this->storeCustomerKey($newCustomerId, $clientId, $user->primaryKey);
        $this->loginCustomer($newCustomerId, $context);

        $this->eventDispatcher->dispatch(new OAuthCustomerRegisteredEvent($newCustomerId, $clientId, $user, $context));
    }

    public function connect(User $user, string $clientId, string $customerId, SalesChannelContext $context, bool $trustEmail = false, bool $disablePasswordLogin = false): void
    {
        if ($trustEmail) {
            $customerEmail = strtolower(trim($context->getCustomer()?->getEmail() ?? ''));
            $providerEmails = array_map(static fn (string $e) => strtolower(trim($e)), $user->emails);

            if ($customerEmail === '' || !\in_array($customerEmail, $providerEmails, true)) {
                throw new OAuthEmailMismatchException();
            }
        }

        $this->assertClientAllowedForEmail($clientId, $user->primaryEmail);
        $enforced = $this->assertClientAllowedForEmail($clientId, $context->getCustomer()?->getEmail() ?? '');

        // Check if the OAuth key is already bound to a different customer
        $existingCustomerId = $this->findCustomerIdByKey($clientId, $user->primaryKey);

        if ($existingCustomerId !== null && $existingCustomerId !== $customerId) {
            throw new OAuthAccountAlreadyConnectedException();
        }

        $connected = $this->storeCustomerKey($customerId, $clientId, $user->primaryKey);
        $this->randomizePasswordIfNeeded($customerId, $disablePasswordLogin || $enforced, $context);

        // connecting the same provider account again changes nothing, so it is not announced again
        if ($connected) {
            // The password may just have been replaced, so other sessions must not outlive it. The customer stays
            // logged in here.
            $this->contextPersister->revokeAllCustomerTokens($customerId, $context->getToken());

            $this->eventDispatcher->dispatch(new OAuthCustomerConnectedEvent($customerId, $clientId, $user, $context));
        }
    }

    public function disconnect(string $clientId, string $customerId, SalesChannelContext $context): void
    {
        $deleted = $this->connection->executeStatement(
            'DELETE FROM tinect_login_oauth_customer_key
             WHERE client_id = :clientId AND customer_id = :customerId',
            [
                'clientId' => Uuid::fromHexToBytes($clientId),
                'customerId' => Uuid::fromHexToBytes($customerId),
            ],
        );

        if ($deleted > 0) {
            $this->eventDispatcher->dispatch(new OAuthCustomerDisconnectedEvent($customerId, $clientId, $context));
        }
    }

    /**
     * Ensures that an email with an enforced domain is only used with one of its enforced clients.
     *
     * @return bool whether the email domain is enforced (and therefore enforced for this client)
     */
    private function assertClientAllowedForEmail(string $clientId, string $email): bool
    {
        $enforcedClientIds = $this->enforcedEmailDomains->getEnforcedClientIds($email);

        if ($enforcedClientIds === []) {
            return false;
        }

        if (!\in_array($clientId, $enforcedClientIds, true)) {
            throw new OAuthEnforcedProviderException();
        }

        return true;
    }

    private function assertClientAllowedForCustomer(string $clientId, string $customerId): bool
    {
        if (!$this->enforcedEmailDomains->hasEnforcedDomains()) {
            return false;
        }

        $email = $this->connection->fetchOne(
            'SELECT email FROM customer WHERE id = :customerId',
            ['customerId' => Uuid::fromHexToBytes($customerId)],
        );

        return $this->assertClientAllowedForEmail($clientId, \is_string($email) ? $email : '');
    }

    /**
     * @param string[] $emails
     */
    private function findActiveCustomerIdByKeyAndEmail(string $clientId, string $primaryKey, array $emails, string $salesChannelId): ?string
    {
        if ($primaryKey === '') {
            return null;
        }

        $emails = array_values(array_unique(array_map(
            static fn (string $e) => strtolower(trim($e)),
            $emails,
        )));

        if (empty($emails)) {
            return null;
        }

        $result = $this->connection->fetchOne(
            'SELECT LOWER(HEX(c.id))
             FROM customer c
             INNER JOIN tinect_login_oauth_customer_key k ON k.customer_id = c.id
             WHERE k.client_id = :clientId
               AND k.primary_key = :primaryKey
               AND LOWER(c.email) IN (:emails)
               AND (c.bound_sales_channel_id = :salesChannelId OR c.bound_sales_channel_id IS NULL)
               AND c.active = 1
               AND c.guest = 0',
            [
                'clientId' => Uuid::fromHexToBytes($clientId),
                'primaryKey' => $primaryKey,
                'emails' => $emails,
                'salesChannelId' => Uuid::fromHexToBytes($salesChannelId),
            ],
            [
                'emails' => ArrayParameterType::STRING,
            ],
        );

        return $result ?: null;
    }

    private function findActiveCustomerIdByKey(string $clientId, string $primaryKey, string $salesChannelId): ?string
    {
        if ($primaryKey === '') {
            return null;
        }

        $result = $this->connection->fetchOne(
            'SELECT LOWER(HEX(k.customer_id))
                 FROM tinect_login_oauth_customer_key k
                 INNER JOIN customer c ON c.id = k.customer_id
                 WHERE k.client_id = :clientId
                   AND k.primary_key = :primaryKey
                   AND (c.bound_sales_channel_id = :salesChannelId OR c.bound_sales_channel_id IS NULL)
                   AND c.active = 1
                   AND c.guest = 0',
            [
                'clientId' => Uuid::fromHexToBytes($clientId),
                'primaryKey' => $primaryKey,
                'salesChannelId' => Uuid::fromHexToBytes($salesChannelId),
            ],
        );

        return $result ?: null;
    }

    private function findCustomerIdByKey(string $clientId, string $primaryKey): ?string
    {
        if ($primaryKey === '') {
            return null;
        }

        $result = $this->connection->fetchOne(
            'SELECT LOWER(HEX(customer_id))
             FROM tinect_login_oauth_customer_key
             WHERE client_id = :clientId
               AND primary_key = :primaryKey',
            [
                'clientId' => Uuid::fromHexToBytes($clientId),
                'primaryKey' => $primaryKey,
            ],
        );

        return $result ?: null;
    }

    /**
     * @param string[] $emails
     */
    private function findActiveCustomerIdByEmail(array $emails, string $salesChannelId): ?string
    {
        $emails = array_values(array_unique(array_map(
            static fn (string $e) => strtolower(trim($e)),
            $emails,
        )));

        if (empty($emails)) {
            return null;
        }

        $result = $this->connection->fetchOne(
            'SELECT LOWER(HEX(id))
             FROM customer
             WHERE LOWER(email) IN (:emails)
               AND (bound_sales_channel_id = :salesChannelId OR bound_sales_channel_id IS NULL)
               AND active = 1
               AND guest = 0
               ORDER BY bound_sales_channel_id DESC',
            [
                'emails' => $emails,
                'salesChannelId' => Uuid::fromHexToBytes($salesChannelId),
            ],
            [
                'emails' => ArrayParameterType::STRING,
            ],
        );

        return $result ?: null;
    }

    private function updateCustomerEmail(string $customerId, string $clientId, string $newEmail, SalesChannelContext $context): void
    {
        $oldEmail = $this->connection->fetchOne(
            'SELECT email FROM customer WHERE id = :customerId',
            ['customerId' => Uuid::fromHexToBytes($customerId)],
        );

        if ($oldEmail === false || $oldEmail === $newEmail) {
            return;
        }

        try {
            $this->connection->executeStatement(
                'UPDATE customer SET email = :email, updated_at = :now WHERE id = :customerId',
                [
                    'customerId' => Uuid::fromHexToBytes($customerId),
                    'email' => $newEmail,
                    'now' => (new \DateTimeImmutable())->format(Defaults::STORAGE_DATE_TIME_FORMAT),
                ],
            );
        } catch (UniqueConstraintViolationException $e) {
            $this->eventDispatcher->dispatch(
                new OAuthCustomerEmailUpdateConflictEvent($customerId, $clientId, $oldEmail, $newEmail, $context, $e)
            );

            return;
        }

        $this->eventDispatcher->dispatch(
            new OAuthCustomerEmailUpdatedEvent($customerId, $clientId, $oldEmail, $newEmail, $context)
        );
    }

    private function randomizePasswordIfNeeded(string $customerId, bool $disablePasswordLogin, SalesChannelContext $context): void
    {
        if (!$disablePasswordLogin) {
            return;
        }

        $this->customerRepository->update(
            [['id' => $customerId, 'password' => Random::getString(32)]],
            $context->getContext(),
        );
    }

    /**
     * @return bool whether the key was stored, false when it existed already
     */
    private function storeCustomerKey(string $customerId, string $clientId, string $primaryKey): bool
    {
        if ($primaryKey === '') {
            return false;
        }

        return (int) $this->connection->executeStatement(
            'INSERT IGNORE INTO tinect_login_oauth_customer_key
                (id, customer_id, client_id, primary_key, created_at)
             VALUES
                (:id, :customerId, :clientId, :primaryKey, :now)',
            [
                'id' => Uuid::randomBytes(),
                'customerId' => Uuid::fromHexToBytes($customerId),
                'clientId' => Uuid::fromHexToBytes($clientId),
                'primaryKey' => $primaryKey,
                'now' => (new \DateTimeImmutable())->format(Defaults::STORAGE_DATE_TIME_FORMAT),
            ],
        ) > 0;
    }

    private function loginCustomer(string $customerId, SalesChannelContext $context): void
    {
        // loginById deliberately bypasses Shopware's password and double-opt-in checks.
        $customer = $this->customerRepository->search(new Criteria([$customerId]), $context->getContext())->getEntities()->first();
        if (!$customer instanceof CustomerEntity) {
            throw new \RuntimeException('The resolved customer could not be loaded.');
        }

        if ($customer->getDoubleOptInRegistration() && $customer->getDoubleOptInConfirmDate() === null) {
            throw new OAuthEmailConfirmationRequiredException();
        }

        $request = $this->requestStack->getMainRequest();
        if ($request !== null) {
            LoginMethod::OAuth->mark($request);
        }

        $this->accountService->loginById($customerId, $context);
    }

    private function registerNewCustomer(User $user, string $clientId, SalesChannelContext $context): string
    {
        $firstName = $user->firstName ?: 'OAuth';
        $lastName = $user->lastName ?: 'User';

        $billingAddress = new DataBag([
            'firstName' => $firstName,
            'lastName' => $lastName,
            'street' => '-',
            'zipcode' => '-',
            'city' => '-',
            'countryId' => $context->getSalesChannel()->getCountryId(),
        ]);

        $storefrontUrl = $this->requestStack->getCurrentRequest()?->attributes->get(RequestTransformer::STOREFRONT_URL) ?? '';

        $data = new RequestDataBag([
            'email' => $user->primaryEmail,
            'password' => Random::getString(32),
            'firstName' => $firstName,
            'lastName' => $lastName,
            'guest' => false,
            'billingAddress' => $billingAddress,
            'acceptedDataProtection' => true,
            'storefrontUrl' => $storefrontUrl,
        ]);

        $registration = new OAuthCustomerRegistrationEvent($user, $clientId, $data, $context);
        $this->eventDispatcher->dispatch($registration);
        if ($registration->deferCompletion) {
            $context->addState(self::STATE_DEFER_COMPLETION);
        }

        if ($user->isEmailVerified($data->getString('email'))) {
            $context->addState(self::STATE_VERIFIED_EMAIL);
        }

        try {
            $response = $this->registerRoute->register($data, $context, false);
        } finally {
            $context->removeState(self::STATE_VERIFIED_EMAIL);
            $context->removeState(self::STATE_DEFER_COMPLETION);
        }

        $customer = $response->getCustomer();
        if ($customer->getDoubleOptInRegistration() && $customer->getDoubleOptInConfirmDate() !== null) {
            // RegisterRoute returns early for double opt-in, even when verification was supplied by the identity service.
            $this->eventDispatcher->dispatch(new CustomerRegisterEvent($context, $customer));
        }

        return $customer->getId();
    }
}
