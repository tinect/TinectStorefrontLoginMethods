<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Migration;

use Doctrine\DBAL\Connection;
use Shopware\Core\Framework\Migration\MigrationStep;
use Tinect\StorefrontLoginMethods\EmailCode\Mail\EmailCodeLoginMails;
use Tinect\StorefrontLoginMethods\Login\Mail\MailFlowInstaller;

class Migration1797549000CreateEmailCodeLoginMail extends MigrationStep
{
    #[\Override]
    public function getCreationTimestamp(): int
    {
        return 1797549000;
    }

    #[\Override]
    public function update(Connection $connection): void
    {
        // sent directly by EmailCodeService, so no flow
        MailFlowInstaller::install(
            $connection,
            EmailCodeLoginMails::CODE_TYPE,
            EmailCodeLoginMails::CODE_TYPE_ID,
            EmailCodeLoginMails::CODE_TEMPLATE_ID,
            null,
            null,
            null,
            EmailCodeLoginMails::code()
        );
    }
}
