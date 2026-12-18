<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Login\Mail;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Shopware\Core\Content\Flow\Dispatching\Action\SendMailAction;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Uuid\Uuid;

/**
 * Creates and removes the mail template types, templates and flows of the plugin.
 * Used by migrations, so it works on the connection only and keeps rows changed by the merchant.
 *
 * @phpstan-type MailTexts array{typeName: string, subject: string, description: string, html: string, plain: string}
 */
final class MailFlowInstaller
{
    /**
     * @param array<'de'|'en', MailTexts> $translations
     * @param array<string, string> $availableEntities
     */
    public static function install(
        Connection $connection,
        string $technicalName,
        string $typeIdHex,
        string $templateIdHex,
        ?string $flowIdHex,
        ?string $eventName,
        ?string $flowName,
        array $translations,
        array $availableEntities = ['customer' => 'customer', 'salesChannel' => 'sales_channel'],
    ): void {
        $now = (new \DateTimeImmutable())->format(Defaults::STORAGE_DATE_TIME_FORMAT);
        $typeId = Uuid::fromHexToBytes($typeIdHex);
        $templateId = Uuid::fromHexToBytes($templateIdHex);

        if (!self::exists($connection, 'mail_template_type', $typeId)) {
            $connection->insert('mail_template_type', [
                'id' => $typeId,
                'technical_name' => $technicalName,
                'available_entities' => json_encode($availableEntities, \JSON_THROW_ON_ERROR),
                'created_at' => $now,
            ]);
        }

        if (!self::exists($connection, 'mail_template', $templateId)) {
            $connection->insert('mail_template', [
                'id' => $templateId,
                'mail_template_type_id' => $typeId,
                'system_default' => 1,
                'created_at' => $now,
            ]);
        }

        foreach (self::getLanguageIds($connection) as $languageId => $locale) {
            $translation = $translations[$locale];

            $connection->executeStatement(
                'INSERT IGNORE INTO `mail_template_type_translation` (`mail_template_type_id`, `language_id`, `name`, `created_at`)
                 VALUES (:typeId, :languageId, :name, :now)',
                ['typeId' => $typeId, 'languageId' => $languageId, 'name' => $translation['typeName'], 'now' => $now]
            );

            $connection->executeStatement(
                'INSERT IGNORE INTO `mail_template_translation`
                    (`mail_template_id`, `language_id`, `sender_name`, `subject`, `description`, `content_html`, `content_plain`, `created_at`)
                 VALUES (:templateId, :languageId, :senderName, :subject, :description, :html, :plain, :now)',
                [
                    'templateId' => $templateId,
                    'languageId' => $languageId,
                    'senderName' => '{{ salesChannel.translated.name }}',
                    'subject' => $translation['subject'],
                    'description' => $translation['description'],
                    'html' => $translation['html'],
                    'plain' => $translation['plain'],
                    'now' => $now,
                ]
            );
        }

        if ($flowIdHex === null || $eventName === null || $flowName === null) {
            return;
        }

        $flowId = Uuid::fromHexToBytes($flowIdHex);
        if (self::exists($connection, 'flow', $flowId)) {
            return;
        }

        $connection->insert('flow', [
            'id' => $flowId,
            'name' => $flowName,
            'event_name' => $eventName,
            'priority' => 1,
            'invalid' => 0,
            'active' => 1,
            'created_at' => $now,
        ]);

        $connection->insert('flow_sequence', [
            'id' => Uuid::randomBytes(),
            'flow_id' => $flowId,
            'action_name' => SendMailAction::ACTION_NAME,
            'config' => json_encode([
                'replyTo' => null,
                'mailTemplateId' => $templateIdHex,
                'documentTypeIds' => [],
                'recipient' => ['data' => [], 'type' => 'default'],
            ], \JSON_THROW_ON_ERROR),
            'position' => 1,
            'display_group' => 1,
            'created_at' => $now,
        ]);
    }

    /**
     * @param list<string> $flowIdsHex
     * @param list<string> $typeIdsHex
     */
    public static function remove(Connection $connection, array $flowIdsHex, array $typeIdsHex): void
    {
        if ($flowIdsHex !== []) {
            $connection->executeStatement(
                'DELETE FROM `flow` WHERE `id` IN (:ids)',
                ['ids' => Uuid::fromHexToBytesList($flowIdsHex)],
                ['ids' => ArrayParameterType::BINARY]
            );
        }

        if ($typeIdsHex === []) {
            return;
        }

        $connection->executeStatement(
            'DELETE FROM `mail_template` WHERE `mail_template_type_id` IN (:ids)',
            ['ids' => Uuid::fromHexToBytesList($typeIdsHex)],
            ['ids' => ArrayParameterType::BINARY]
        );
        $connection->executeStatement(
            'DELETE FROM `mail_template_type` WHERE `id` IN (:ids)',
            ['ids' => Uuid::fromHexToBytesList($typeIdsHex)],
            ['ids' => ArrayParameterType::BINARY]
        );
    }

    /**
     * German languages get the German texts, all others (including the system default language) the English ones.
     *
     * @return array<string, 'de'|'en'>
     */
    private static function getLanguageIds(Connection $connection): array
    {
        /** @var array<string, string> $languages */
        $languages = $connection->fetchAllKeyValue(
            'SELECT `language`.`id`, `locale`.`code`
             FROM `language`
             INNER JOIN `locale` ON `locale`.`id` = `language`.`translation_code_id`'
        );

        $result = [];
        foreach ($languages as $languageId => $code) {
            $result[$languageId] = str_starts_with($code, 'de-') ? 'de' : 'en';
        }

        $result[Uuid::fromHexToBytes(Defaults::LANGUAGE_SYSTEM)] ??= 'en';

        return $result;
    }

    private static function exists(Connection $connection, string $table, string $id): bool
    {
        return (bool) $connection->fetchOne(
            \sprintf('SELECT 1 FROM `%s` WHERE `id` = :id', $table),
            ['id' => $id]
        );
    }
}
