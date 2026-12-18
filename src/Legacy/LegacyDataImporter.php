<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Legacy;

use Doctrine\DBAL\Connection;
use Shopware\Core\Defaults;
use Shopware\Core\Framework\Context;
use Shopware\Core\Framework\DataAbstractionLayer\EntityRepository;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Copies the data of the single plugins into the own tables. Their data is only read, never changed.
 *
 * Each source is copied once, when this plugin is activated. Copying again would bring back data that was removed
 * here in the meantime, e.g. a passkey the customer deleted. tinect-login:legacy:import --force does it on purpose.
 */
readonly class LegacyDataImporter
{
    /**
     * @param EntityRepository<\Shopware\Core\Content\Flow\FlowCollection> $flowRepository
     */
    public function __construct(
        private Connection $connection,
        private SystemConfigService $systemConfigService,
        #[Autowire(service: 'flow.repository')]
        private EntityRepository $flowRepository,
    ) {
    }

    /**
     * Copies all sources that have data and were not copied before.
     *
     * @return array<string, array<string, int>> source => what was copied
     */
    public function importAll(Context $context): array
    {
        $result = [];
        foreach (LegacySource::cases() as $source) {
            $counts = $this->import($source, false, $context);
            if ($counts !== null) {
                $result[$source->value] = $counts;
            }
        }

        return $result;
    }

    /**
     * With $force, the own tables of the source are emptied and copied again. Mail templates, flows, config and
     * privileges are copied on the first import only, so later changes made here are kept.
     *
     * @return array<string, int>|null what was copied, null if the source has no data or was copied before
     */
    public function import(LegacySource $source, bool $force, Context $context): ?array
    {
        if (!$this->hasData($source)) {
            return null;
        }

        $firstImport = $this->getImportedAt($source) === null;
        if (!$firstImport && !$force) {
            return null;
        }

        $counts = [];
        $flowIds = [];
        $this->connection->transactional(function () use ($source, $force, $firstImport, &$counts, &$flowIds): void {
            if ($force) {
                foreach (array_reverse($source->tables()) as $target) {
                    $this->connection->executeStatement(\sprintf('DELETE FROM `%s`', $target));
                }
            }

            foreach ($source->tables() as $sourceTable => $target) {
                // older versions of the single plugins do not have all tables yet
                $counts[$target] = $this->tableExists($sourceTable) ? $this->copyTable($sourceTable, $target) : 0;
            }

            if (!$firstImport) {
                return;
            }

            $templateIds = $this->copyMailTemplates($source);
            $counts['mail_template'] = \count($templateIds);

            $flowIds = $this->copyFlows($source, $templateIds);
            $counts['flow'] = \count($flowIds);

            $counts['system_config'] = $this->copyConfig($source);
            $counts['acl_role'] = $this->copyPrivileges($source);
        });

        if ($flowIds !== []) {
            $this->buildFlowPayloads($flowIds, $context);
        }

        $this->systemConfigService->set($source->markerKey(), (new \DateTimeImmutable())->format(\DATE_ATOM));

        return $counts;
    }

    /**
     * Whether the single plugin was installed at some point: one of its tables exists.
     * Shops that never had it have nothing to copy, then nothing happens.
     */
    public function hasData(LegacySource $source): bool
    {
        foreach (array_keys($source->tables()) as $table) {
            if ($this->tableExists($table)) {
                return true;
            }
        }

        return false;
    }

    public function getImportedAt(LegacySource $source): ?string
    {
        $value = $this->systemConfigService->getString($source->markerKey());

        return $value === '' ? null : $value;
    }

    /**
     * Admin notification after the import on activation.
     *
     * @param array<string, array<string, int>> $result
     * @param list<LegacySource> $installed single plugins that are still installed
     */
    public function notify(array $result, array $installed): void
    {
        $lines = [];
        foreach ($result as $sourceValue => $counts) {
            $source = LegacySource::from($sourceValue);
            $details = [];
            foreach ($counts as $table => $count) {
                $details[] = $count . ' ' . $table;
            }

            $lines[] = \sprintf('Data of "%s" was taken over (%s).', $source->label(), implode(', ', $details));
        }

        foreach ($installed as $source) {
            $lines[] = $source === LegacySource::TwoFactor
                ? \sprintf('"%s" is still installed: update it to 9.0 or higher, it then only protects administration users. Do not uninstall it if you use the 2FA for administration users.', $source->label())
                : \sprintf('"%s" is still installed and can be uninstalled now.', $source->label());
        }

        if ($lines === []) {
            return;
        }

        $this->connection->insert('notification', [
            'id' => Uuid::randomBytes(),
            'status' => 'info',
            'message' => 'Customer login: ' . implode(' ', $lines),
            'admin_only' => 1,
            'required_privileges' => '[]',
            'created_at' => (new \DateTimeImmutable())->format(Defaults::STORAGE_DATE_TIME_FORMAT),
        ]);
    }

    private function copyTable(string $source, string $target): int
    {
        // older versions of the single plugins may lack columns, those get the defaults of the own table
        $columns = array_values(array_intersect($this->getColumns($target), $this->getColumns($source)));
        $list = implode(', ', array_map(static fn (string $column): string => '`' . $column . '`', $columns));

        // IGNORE skips rows of customers that no longer exist
        return (int) $this->connection->executeStatement(
            \sprintf('INSERT IGNORE INTO `%s` (%s) SELECT %s FROM `%s`', $target, $list, $list, $source)
        );
    }

    /**
     * The templates of the old mail template types become templates of the own types, the default one replaces the
     * own default template, so texts changed by the merchant are kept.
     *
     * @return array<string, string> old template id => own template id
     */
    private function copyMailTemplates(LegacySource $source): array
    {
        $now = (new \DateTimeImmutable())->format(Defaults::STORAGE_DATE_TIME_FORMAT);
        $templateIds = [];

        foreach ($source->mailTemplateTypes() as $technicalName => [$typeIdHex, $defaultTemplateIdHex]) {
            $oldTypeId = $this->connection->fetchOne(
                'SELECT `id` FROM `mail_template_type` WHERE `technical_name` = :name',
                ['name' => $technicalName]
            );
            if (!\is_string($oldTypeId)) {
                continue;
            }

            /** @var list<array{id: string, system_default: int|string}> $templates */
            $templates = $this->connection->fetchAllAssociative(
                'SELECT `id`, `system_default` FROM `mail_template`
                 WHERE `mail_template_type_id` = :typeId
                 ORDER BY `system_default` DESC, `created_at` ASC',
                ['typeId' => $oldTypeId]
            );

            $defaultTaken = false;
            foreach ($templates as $template) {
                if (!$defaultTaken && (int) $template['system_default'] === 1) {
                    $defaultTaken = true;
                    $newId = Uuid::fromHexToBytes($defaultTemplateIdHex);
                    $this->ensureMailTemplate($newId, Uuid::fromHexToBytes($typeIdHex), true, $now);
                } else {
                    $newId = Uuid::randomBytes();
                    $this->ensureMailTemplate($newId, Uuid::fromHexToBytes($typeIdHex), false, $now);
                }

                $this->connection->executeStatement(
                    'INSERT INTO `mail_template_translation`
                        (`mail_template_id`, `language_id`, `sender_name`, `subject`, `description`, `content_html`, `content_plain`, `custom_fields`, `created_at`)
                     SELECT :newId, `language_id`, `sender_name`, `subject`, `description`, `content_html`, `content_plain`, `custom_fields`, :now
                     FROM `mail_template_translation`
                     WHERE `mail_template_id` = :oldId
                     ON DUPLICATE KEY UPDATE
                        `sender_name` = VALUES(`sender_name`),
                        `subject` = VALUES(`subject`),
                        `description` = VALUES(`description`),
                        `content_html` = VALUES(`content_html`),
                        `content_plain` = VALUES(`content_plain`),
                        `custom_fields` = VALUES(`custom_fields`),
                        `updated_at` = :now',
                    ['newId' => $newId, 'oldId' => $template['id'], 'now' => $now]
                );

                $templateIds[Uuid::fromBytesToHex($template['id'])] = Uuid::fromBytesToHex($newId);
            }
        }

        return $templateIds;
    }

    private function ensureMailTemplate(string $id, string $typeId, bool $systemDefault, string $now): void
    {
        $this->connection->executeStatement(
            'INSERT IGNORE INTO `mail_template` (`id`, `mail_template_type_id`, `system_default`, `created_at`)
             VALUES (:id, :typeId, :systemDefault, :now)',
            ['id' => $id, 'typeId' => $typeId, 'systemDefault' => (int) $systemDefault, 'now' => $now]
        );
    }

    /**
     * Flows of the old events are copied to the own events. The old default flow replaces the own default flow, so
     * its state and changed actions are kept; the own default flow is deactivated if the merchant deleted the old one.
     *
     * @param array<string, string> $templateIds old template id => own template id
     *
     * @return list<string> ids of the written own flows
     */
    private function copyFlows(LegacySource $source, array $templateIds): array
    {
        $now = (new \DateTimeImmutable())->format(Defaults::STORAGE_DATE_TIME_FORMAT);
        $flowIds = [];

        foreach ($source->flowEvents() as $oldEvent => [$newEvent, $newDefaultFlowIdHex, $oldDefaultFlowIdHex]) {
            $newDefaultFlowId = Uuid::fromHexToBytes($newDefaultFlowIdHex);
            $newDefaultExists = (bool) $this->connection->fetchOne('SELECT 1 FROM `flow` WHERE `id` = :id', ['id' => $newDefaultFlowId]);
            $oldDefaultFound = false;

            /** @var list<array<string, mixed>> $flows */
            $flows = $this->connection->fetchAllAssociative('SELECT * FROM `flow` WHERE `event_name` = :event', ['event' => $oldEvent]);

            foreach ($flows as $flow) {
                $oldFlowId = $flow['id'];
                if (!\is_string($oldFlowId)) {
                    continue;
                }

                if ($newDefaultExists && Uuid::fromBytesToHex($oldFlowId) === $oldDefaultFlowIdHex) {
                    $oldDefaultFound = true;
                    $newFlowId = $newDefaultFlowId;
                    $this->connection->update('flow', [
                        'name' => $flow['name'],
                        'description' => $flow['description'],
                        'priority' => $flow['priority'],
                        'active' => $flow['active'],
                        'custom_fields' => $flow['custom_fields'],
                        'updated_at' => $now,
                    ], ['id' => $newFlowId]);
                    $this->connection->delete('flow_sequence', ['flow_id' => $newFlowId]);
                } else {
                    $newFlowId = Uuid::randomBytes();
                    $this->connection->insert('flow', [
                        ...$flow,
                        'id' => $newFlowId,
                        'event_name' => $newEvent,
                        'payload' => null,
                        'created_at' => $now,
                        'updated_at' => null,
                    ]);
                }

                $this->copyFlowSequences($oldFlowId, $newFlowId, $templateIds, $now);
                $flowIds[] = Uuid::fromBytesToHex($newFlowId);
            }

            // the old default flow is missing although its mail template type exists: the merchant deleted it
            if ($newDefaultExists && !$oldDefaultFound && $this->oldMailTypeExistsForEvent($source, $oldEvent)) {
                $this->connection->update('flow', ['active' => 0, 'updated_at' => $now], ['id' => $newDefaultFlowId]);
                $flowIds[] = $newDefaultFlowIdHex;
            }
        }

        return array_values(array_unique($flowIds));
    }

    /**
     * @param array<string, string> $templateIds
     */
    private function copyFlowSequences(string $oldFlowId, string $newFlowId, array $templateIds, string $now): void
    {
        /** @var list<array<string, mixed>> $sequences */
        $sequences = $this->connection->fetchAllAssociative(
            'SELECT * FROM `flow_sequence` WHERE `flow_id` = :flowId',
            ['flowId' => $oldFlowId]
        );

        $ids = [];
        foreach ($sequences as $sequence) {
            if (\is_string($sequence['id'])) {
                $ids[$sequence['id']] = Uuid::randomBytes();
            }
        }

        // parents first, parent_id references flow_sequence
        $inserted = [];
        while ($sequences !== []) {
            $progress = false;
            foreach ($sequences as $key => $sequence) {
                $oldId = $sequence['id'];
                $parentId = $sequence['parent_id'];
                if (!\is_string($oldId)) {
                    unset($sequences[$key]);

                    continue;
                }

                if (\is_string($parentId) && isset($ids[$parentId]) && !isset($inserted[$parentId])) {
                    continue;
                }

                $this->connection->insert('flow_sequence', [
                    ...$sequence,
                    'id' => $ids[$oldId],
                    'flow_id' => $newFlowId,
                    'parent_id' => \is_string($parentId) ? ($ids[$parentId] ?? null) : null,
                    'config' => $this->mapSequenceConfig($sequence['config'], $templateIds),
                    'created_at' => $now,
                    'updated_at' => null,
                ]);

                $inserted[$oldId] = true;
                unset($sequences[$key]);
                $progress = true;
            }

            if (!$progress) {
                break;
            }
        }
    }

    /**
     * @param array<string, string> $templateIds
     */
    private function mapSequenceConfig(mixed $config, array $templateIds): mixed
    {
        if (!\is_string($config)) {
            return $config;
        }

        $decoded = json_decode($config, true);
        if (!\is_array($decoded) || !\is_string($decoded['mailTemplateId'] ?? null)) {
            return $config;
        }

        $decoded['mailTemplateId'] = $templateIds[$decoded['mailTemplateId']] ?? $decoded['mailTemplateId'];

        return json_encode($decoded, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);
    }

    private function oldMailTypeExistsForEvent(LegacySource $source, string $oldEvent): bool
    {
        // each old flow event has its mail template type, created together with the default flow
        $index = array_search($oldEvent, array_keys($source->flowEvents()), true);
        $technicalName = array_keys($source->mailTemplateTypes())[$index === false ? -1 : $index] ?? null;
        if ($technicalName === null) {
            return false;
        }

        return (bool) $this->connection->fetchOne(
            'SELECT 1 FROM `mail_template_type` WHERE `technical_name` = :name',
            ['name' => $technicalName]
        );
    }

    /**
     * The flow payload is built by the flow indexer, which runs when the flows are written through the DAL.
     *
     * @param list<string> $flowIds
     */
    private function buildFlowPayloads(array $flowIds, Context $context): void
    {
        /** @var array<string, int|string> $active */
        $active = $this->connection->fetchAllKeyValue(
            'SELECT LOWER(HEX(`id`)), `active` FROM `flow` WHERE `id` IN (:ids)',
            ['ids' => Uuid::fromHexToBytesList($flowIds)],
            ['ids' => \Doctrine\DBAL\ArrayParameterType::BINARY]
        );

        $payload = [];
        foreach ($active as $id => $value) {
            $payload[] = ['id' => $id, 'active' => (bool) $value];
        }

        if ($payload !== []) {
            $this->flowRepository->update($payload, $context);
        }
    }

    private function copyConfig(LegacySource $source): int
    {
        $count = 0;
        foreach ($source->configKeys() as $oldKey => $newKey) {
            /** @var list<array{configuration_value: string, sales_channel_id: string|null}> $rows */
            $rows = $this->connection->fetchAllAssociative(
                'SELECT `configuration_value`, `sales_channel_id` FROM `system_config` WHERE `configuration_key` = :key',
                ['key' => $oldKey]
            );

            foreach ($rows as $row) {
                $decoded = json_decode($row['configuration_value'], true);
                $value = \is_array($decoded) && \array_key_exists('_value', $decoded) ? $decoded['_value'] : null;
                if ($value !== null && !\is_scalar($value) && !\is_array($value)) {
                    continue;
                }
                $salesChannelId = $row['sales_channel_id'] !== null ? Uuid::fromBytesToHex($row['sales_channel_id']) : null;

                $this->systemConfigService->set($newKey, $value, $salesChannelId);
                ++$count;
            }
        }

        return $count;
    }

    /**
     * Roles with privileges of the old entities get the same privileges for the own entities. The old ones stay.
     */
    private function copyPrivileges(LegacySource $source): int
    {
        $prefixes = $source->aclPrefixes();
        if ($prefixes === []) {
            return 0;
        }

        /** @var list<array{id: string, privileges: string}> $roles */
        $roles = $this->connection->fetchAllAssociative('SELECT `id`, `privileges` FROM `acl_role`');
        $count = 0;

        foreach ($roles as $role) {
            $decoded = json_decode($role['privileges'], true);
            if (!\is_array($decoded)) {
                continue;
            }

            $privileges = array_values(array_filter($decoded, \is_string(...)));

            $added = [];
            foreach ($privileges as $privilege) {
                foreach ($prefixes as $old => $new) {
                    // "entity:read" privileges and "entity.viewer" role keys
                    if (str_starts_with($privilege, $old . ':') || str_starts_with($privilege, $old . '.')) {
                        $added[] = $new . substr($privilege, \strlen($old));
                    }
                }
            }

            $merged = array_values(array_unique([...$privileges, ...$added]));
            if (\count($merged) === \count($privileges)) {
                continue;
            }

            $this->connection->update('acl_role', [
                'privileges' => json_encode($merged, \JSON_THROW_ON_ERROR),
                'updated_at' => (new \DateTimeImmutable())->format(Defaults::STORAGE_DATE_TIME_FORMAT),
            ], ['id' => $role['id']]);
            ++$count;
        }

        return $count;
    }

    private function tableExists(string $table): bool
    {
        return (bool) $this->connection->fetchOne(
            'SELECT 1 FROM `information_schema`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = :table',
            ['table' => $table]
        );
    }

    /**
     * @return list<string>
     */
    private function getColumns(string $table): array
    {
        /** @var list<string> $columns */
        $columns = $this->connection->fetchFirstColumn(\sprintf('SHOW COLUMNS FROM `%s`', $table));

        return $columns;
    }
}
