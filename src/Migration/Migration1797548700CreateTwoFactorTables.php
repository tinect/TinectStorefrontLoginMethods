<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
use Tinect\StorefrontLoginMethods\Login\Mail\MailFlowInstaller;
use Tinect\StorefrontLoginMethods\TwoFactor\Mail\TwoFactorMails;

/**
 * Secrets live in their own tables instead of a DAL entity or custom field, so no API, search filter or template can
 * ever read them.
 */
class Migration1797548700CreateTwoFactorTables extends MigrationStep
{
    #[\Override]
    public function getCreationTimestamp(): int
    {
        return 1797548700;
    }

    #[\Override]
    public function update(Connection $connection): void
    {
        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `tinect_login_2fa_secret` (
                `customer_id` BINARY(16) NOT NULL,
                `secret` VARCHAR(255) NOT NULL,
                `last_timestep` BIGINT UNSIGNED NULL,
                `created_at` DATETIME(3) NOT NULL,
                PRIMARY KEY (`customer_id`),
                CONSTRAINT `fk.tinect_login_2fa_secret.customer_id` FOREIGN KEY (`customer_id`)
                    REFERENCES `customer` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');

        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `tinect_login_2fa_email` (
                `customer_id` BINARY(16) NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                PRIMARY KEY (`customer_id`),
                CONSTRAINT `fk.tinect_login_2fa_email.customer_id` FOREIGN KEY (`customer_id`)
                    REFERENCES `customer` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');

        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `tinect_login_2fa_challenge` (
                `id` BINARY(32) NOT NULL,
                `customer_id` BINARY(16) NOT NULL,
                `code_hash` VARCHAR(64) NOT NULL,
                `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
                `expires_at` DATETIME(3) NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                PRIMARY KEY (`id`),
                KEY `idx.tinect_login_2fa_challenge.expires_at` (`expires_at`),
                CONSTRAINT `fk.tinect_login_2fa_challenge.customer_id` FOREIGN KEY (`customer_id`)
                    REFERENCES `customer` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');

        $connection->executeStatement('
            CREATE TABLE IF NOT EXISTS `tinect_login_2fa_trusted_device` (
                `id` BINARY(16) NOT NULL,
                `customer_id` BINARY(16) NOT NULL,
                `token_hash` BINARY(32) NOT NULL,
                `password_fingerprint` BINARY(32) NOT NULL,
                `user_agent` VARCHAR(255) NULL,
                `expires_at` DATETIME(3) NOT NULL,
                `last_used_at` DATETIME(3) NOT NULL,
                `created_at` DATETIME(3) NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq.tinect_login_2fa_trusted_device.token_hash` (`token_hash`),
                KEY `idx.tinect_login_2fa_trusted_device.customer_id` (`customer_id`),
                KEY `idx.tinect_login_2fa_trusted_device.expires_at` (`expires_at`),
                CONSTRAINT `fk.tinect_login_2fa_trusted_device.customer_id` FOREIGN KEY (`customer_id`)
                    REFERENCES `customer` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ');

        MailFlowInstaller::install(
            $connection,
            TwoFactorMails::EMAIL_CODE_TYPE,
            TwoFactorMails::EMAIL_CODE_TYPE_ID,
            TwoFactorMails::EMAIL_CODE_TEMPLATE_ID,
            null,
            null,
            null,
            TwoFactorMails::emailCode()
        );
    }
}
