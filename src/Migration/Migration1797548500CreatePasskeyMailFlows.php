<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
use Tinect\StorefrontLoginMethods\Login\Mail\MailFlowInstaller;
use Tinect\StorefrontLoginMethods\Passkey\Event\PasskeyAddedEvent;
use Tinect\StorefrontLoginMethods\Passkey\Event\PasswordLoginDisabledEvent;
use Tinect\StorefrontLoginMethods\Passkey\Event\PasswordLoginEnabledEvent;
use Tinect\StorefrontLoginMethods\Passkey\Mail\PasskeyMails;

class Migration1797548500CreatePasskeyMailFlows extends MigrationStep
{
    #[\Override]
    public function getCreationTimestamp(): int
    {
        return 1797548500;
    }

    #[\Override]
    public function update(Connection $connection): void
    {
        MailFlowInstaller::install(
            $connection,
            PasskeyMails::PASSKEY_ADDED_TYPE,
            PasskeyMails::PASSKEY_ADDED_TYPE_ID,
            PasskeyMails::PASSKEY_ADDED_TEMPLATE_ID,
            PasskeyMails::PASSKEY_ADDED_FLOW_ID,
            PasskeyAddedEvent::EVENT_NAME,
            'Passkey added',
            PasskeyMails::passkeyAdded()
        );

        MailFlowInstaller::install(
            $connection,
            PasskeyMails::PASSWORD_LOGIN_DISABLED_TYPE,
            PasskeyMails::PASSWORD_LOGIN_DISABLED_TYPE_ID,
            PasskeyMails::PASSWORD_LOGIN_DISABLED_TEMPLATE_ID,
            PasskeyMails::PASSWORD_LOGIN_DISABLED_FLOW_ID,
            PasswordLoginDisabledEvent::EVENT_NAME,
            'Password login disabled',
            PasskeyMails::passwordLoginDisabled()
        );

        MailFlowInstaller::install(
            $connection,
            PasskeyMails::PASSWORD_LOGIN_ENABLED_TYPE,
            PasskeyMails::PASSWORD_LOGIN_ENABLED_TYPE_ID,
            PasskeyMails::PASSWORD_LOGIN_ENABLED_TEMPLATE_ID,
            PasskeyMails::PASSWORD_LOGIN_ENABLED_FLOW_ID,
            PasswordLoginEnabledEvent::EVENT_NAME,
            'Password login enabled',
            PasskeyMails::passwordLoginEnabled()
        );

        $this->registerIndexer($connection, 'flow.indexer');
    }
}
