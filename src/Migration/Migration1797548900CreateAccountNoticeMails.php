<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
use Tinect\StorefrontLoginMethods\Login\Mail\MailFlowInstaller;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthAccountDisconnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Mail\OAuthMails;
use Tinect\StorefrontLoginMethods\TwoFactor\Event\TwoFactorDisabledEvent;
use Tinect\StorefrontLoginMethods\TwoFactor\Mail\TwoFactorMails;

class Migration1797548900CreateAccountNoticeMails extends MigrationStep
{
    #[\Override]
    public function getCreationTimestamp(): int
    {
        return 1797548900;
    }

    #[\Override]
    public function update(Connection $connection): void
    {
        MailFlowInstaller::install(
            $connection,
            OAuthMails::DISCONNECTED_TYPE,
            OAuthMails::DISCONNECTED_TYPE_ID,
            OAuthMails::DISCONNECTED_TEMPLATE_ID,
            OAuthMails::DISCONNECTED_FLOW_ID,
            OAuthAccountDisconnectedEvent::EVENT_NAME,
            'Social login removed',
            OAuthMails::disconnected()
        );

        MailFlowInstaller::install(
            $connection,
            TwoFactorMails::DISABLED_TYPE,
            TwoFactorMails::DISABLED_TYPE_ID,
            TwoFactorMails::DISABLED_TEMPLATE_ID,
            TwoFactorMails::DISABLED_FLOW_ID,
            TwoFactorDisabledEvent::EVENT_NAME,
            'Two-factor authentication turned off',
            TwoFactorMails::disabled()
        );

        $this->registerIndexer($connection, 'flow.indexer');
    }
}
