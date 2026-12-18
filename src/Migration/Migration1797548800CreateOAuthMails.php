<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
use Tinect\StorefrontLoginMethods\Login\Mail\MailFlowInstaller;
use Tinect\StorefrontLoginMethods\OAuth\Event\OAuthAccountConnectedEvent;
use Tinect\StorefrontLoginMethods\OAuth\Mail\OAuthMails;

class Migration1797548800CreateOAuthMails extends MigrationStep
{
    #[\Override]
    public function getCreationTimestamp(): int
    {
        return 1797548800;
    }

    #[\Override]
    public function update(Connection $connection): void
    {
        MailFlowInstaller::install(
            $connection,
            OAuthMails::CONNECTED_TYPE,
            OAuthMails::CONNECTED_TYPE_ID,
            OAuthMails::CONNECTED_TEMPLATE_ID,
            OAuthMails::CONNECTED_FLOW_ID,
            OAuthAccountConnectedEvent::EVENT_NAME,
            'Social login connected',
            OAuthMails::connected()
        );

        // sent directly by EmailCodeService, so no flow
        MailFlowInstaller::install(
            $connection,
            OAuthMails::CONNECT_CODE_TYPE,
            OAuthMails::CONNECT_CODE_TYPE_ID,
            OAuthMails::CONNECT_CODE_TEMPLATE_ID,
            null,
            null,
            null,
            OAuthMails::connectCode()
        );

        $this->registerIndexer($connection, 'flow.indexer');
    }
}
