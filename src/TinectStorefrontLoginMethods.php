<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Plugin;
use Shopware\Core\Framework\Plugin\Context\ActivateContext;
use Shopware\Core\Framework\Plugin\Context\UninstallContext;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Tinect\StorefrontLoginMethods\EmailCode\Mail\EmailCodeLoginMails;
use Tinect\StorefrontLoginMethods\Legacy\LegacyDataImporter;
use Tinect\StorefrontLoginMethods\Legacy\LegacyPluginGuard;
use Tinect\StorefrontLoginMethods\Login\Mail\MailFlowInstaller;
use Tinect\StorefrontLoginMethods\OAuth\Mail\OAuthMails;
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

    /**
     * Takes over the data of the single plugins on the first activation. Their routes and login hooks would collide,
     * so activating is refused while one of them is active.
     *
     * The plugin's own services are not in the container yet, so the importer is built here.
     */
    public function activate(ActivateContext $activateContext): void
    {
        $container = $this->container;
        if ($container === null) {
            return;
        }

        $connection = $container->get(Connection::class);
        $systemConfigService = $container->get(SystemConfigService::class);
        $flowRepository = $container->get('flow.repository');
        if (!$connection instanceof Connection || !$systemConfigService instanceof SystemConfigService || !$flowRepository instanceof EntityRepository) {
            return;
        }

        $guard = new LegacyPluginGuard($connection);
        $guard->assertNoneActive();

        /** @var EntityRepository<\Shopware\Core\Content\Flow\FlowCollection> $flowRepository */
        $importer = new LegacyDataImporter($connection, $systemConfigService, $flowRepository);
        $importer->notify($importer->importAll($activateContext->getContext()), $guard->getInstalled());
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
        MailFlowInstaller::remove($connection, TwoFactorMails::FLOW_IDS, TwoFactorMails::TYPE_IDS);
        MailFlowInstaller::remove($connection, OAuthMails::FLOW_IDS, OAuthMails::TYPE_IDS);
        MailFlowInstaller::remove($connection, EmailCodeLoginMails::FLOW_IDS, EmailCodeLoginMails::TYPE_IDS);

        // flows copied from the single plugins have random ids, the events are only ours
        $connection->executeStatement('DELETE FROM `flow` WHERE `event_name` LIKE \'tinect\\_login.%\'');

        // a new installation takes over the data of the single plugins again
        $connection->executeStatement('DELETE FROM `system_config` WHERE `configuration_key` LIKE \'TinectStorefrontLoginMethods.legacy.%\'');
    }
}
