<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;

class Migration1797548600CreateOAuthTables extends MigrationStep
{
    #[\Override]
    public function getCreationTimestamp(): int
    {
        return 1797548600;
    }

    #[\Override]
    public function update(Connection $connection): void
    {
        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `tinect_login_oauth_client` (
                `id` BINARY(16) NOT NULL,
                `name` VARCHAR(255) NOT NULL,
                `provider` VARCHAR(64) NOT NULL,
                `active` TINYINT(1) NOT NULL DEFAULT 0,
                `config` JSON NOT NULL,
                `connect_only` TINYINT(1) NOT NULL DEFAULT 0,
                `trust_email` TINYINT(1) NOT NULL DEFAULT 0,
                `update_email_on_login` TINYINT(1) NOT NULL DEFAULT 0,
                `disable_password_login` TINYINT(1) NOT NULL DEFAULT 1,
                `hide_login_button` TINYINT(1) NOT NULL DEFAULT 0,
                `enforced_email_domains` JSON NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');

        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `tinect_login_oauth_customer_key` (
                `id` BINARY(16) NOT NULL,
                `customer_id` BINARY(16) NOT NULL,
                `client_id` BINARY(16) NOT NULL,
                `primary_key` VARCHAR(256) NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                `updated_at` DATETIME(3) NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq.tinect_login_oauth_customer_key.client_primary` (`client_id`, `primary_key`),
                KEY `idx.tinect_login_oauth_customer_key.customer_id` (`customer_id`),
                CONSTRAINT `fk.tinect_login_oauth_customer_key.customer_id` FOREIGN KEY (`customer_id`)
                    REFERENCES `customer` (`id`) ON DELETE CASCADE,
                CONSTRAINT `fk.tinect_login_oauth_customer_key.client_id` FOREIGN KEY (`client_id`)
                    REFERENCES `tinect_login_oauth_client` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');
    }
}
