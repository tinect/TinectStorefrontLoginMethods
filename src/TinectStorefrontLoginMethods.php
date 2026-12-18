<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Tinect\StorefrontLoginMethods\Login\Mail\MailFlowInstaller;
use Tinect\StorefrontLoginMethods\Passkey\Mail\PasskeyMails;
use Tinect\StorefrontLoginMethods\TwoFactor\Mail\TwoFactorMails;

class TinectStorefrontLoginMethods extends Plugin
{
    /**
     * Only the plugin's own tables. Tables of the previous single plugins are never touched.
     */
    private const TABLES = [
        'tinect_login_passkey',
        'tinect_login_customer_setting',
        'tinect_login_oauth_customer_key',
        'tinect_login_oauth_client',
        'tinect_login_2fa_secret',
        'tinect_login_2fa_email',
        'tinect_login_2fa_challenge',
        'tinect_login_2fa_trusted_device',
    ];

    public function executeComposerCommands(): bool
    {
        return true;
    }

    public function uninstall(UninstallContext $uninstallContext): void
    {
        if ($uninstallContext->keepUserData()) {
            return;
        }

        $connection = $this->container?->get(Connection::class);
        if (!$connection instanceof Connection) {
            return;
        }

        foreach (self::TABLES as $table) {
            $connection->executeStatement(\sprintf('DROP TABLE IF EXISTS `%s`', $table));
        }

        MailFlowInstaller::remove($connection, PasskeyMails::FLOW_IDS, PasskeyMails::TYPE_IDS);
        MailFlowInstaller::remove($connection, [], TwoFactorMails::TYPE_IDS);
    }
}
