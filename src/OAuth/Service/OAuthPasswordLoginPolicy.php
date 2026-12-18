<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\OAuth\Service;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Tells whether social login rules out the password login of an e-mail address:
 * its domain is enforced to a client, or the customer is connected to a client that disables the password login.
 */
final readonly class OAuthPasswordLoginPolicy
{
    public function __construct(
        private Connection $connection,
        private EnforcedEmailDomainService $enforcedEmailDomains,
    ) {
    }

    public function isPasswordLoginDisabled(string $email, string $salesChannelId): bool
    {
        // Email domain is enforced to log in via OAuth, no account lookup needed
        if ($this->enforcedEmailDomains->getEnforcedClientIds($email) !== []) {
            return true;
        }

        $result = $this->connection->fetchOne(
            'SELECT 1
             FROM customer c
             INNER JOIN tinect_login_oauth_customer_key k ON k.customer_id = c.id
             INNER JOIN tinect_login_oauth_client cl ON cl.id = k.client_id
             WHERE LOWER(c.email) = :email
               AND (c.bound_sales_channel_id = :salesChannelId OR c.bound_sales_channel_id IS NULL)
               AND c.guest = 0
               AND cl.disable_password_login = 1
               AND cl.active = 1
             LIMIT 1',
            [
                'email' => strtolower(trim($email)),
                'salesChannelId' => Uuid::fromHexToBytes($salesChannelId),
            ],
        );

        return $result !== false;
    }
}
