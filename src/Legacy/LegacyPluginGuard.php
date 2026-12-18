<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Legacy;

use Doctrine\DBAL\Connection;

/**
 * The single plugins register the same routes, login buttons and 2FA prompt. Both active at once would not work, so
 * this plugin is only activated while they are inactive. Inactive but installed is fine: their data is final then.
 */
readonly class LegacyPluginGuard
{
    public function __construct(private Connection $connection)
    {
    }

    /**
     * @return list<LegacySource>
     */
    public function getActive(): array
    {
        $active = [];
        foreach ($this->getPluginStates() as $name => $state) {
            $source = $this->findSource($name);
            if ($source === null || !$state['active']) {
                continue;
            }

            $collisionClass = $source->collisionClass();
            if ($collisionClass !== null && !class_exists($collisionClass)) {
                continue;
            }

            $active[] = $source;
        }

        return $active;
    }

    /**
     * Installed single plugins, active or not, that only remain to be uninstalled.
     * The 2FA plugin without the customer 2FA stays for the administration users.
     *
     * @return list<LegacySource>
     */
    public function getInstalled(): array
    {
        $installed = [];
        foreach ($this->getPluginStates() as $name => $state) {
            $source = $this->findSource($name);
            if ($source === null || !$state['installed']) {
                continue;
            }

            $collisionClass = $source->collisionClass();
            if ($collisionClass !== null && !class_exists($collisionClass)) {
                continue;
            }

            $installed[] = $source;
        }

        return $installed;
    }

    public function assertNoneActive(): void
    {
        $active = $this->getActive();
        if ($active !== []) {
            throw LegacyPluginActiveException::create($active);
        }
    }

    /**
     * @return array<string, array{active: bool, installed: bool}>
     */
    private function getPluginStates(): array
    {
        /** @var list<array{name: string, active: int|string, installed_at: string|null}> $rows */
        $rows = $this->connection->fetchAllAssociative(
            'SELECT `name`, `active`, `installed_at` FROM `plugin` WHERE `name` IN (:names)',
            ['names' => array_map(static fn (LegacySource $source): string => $source->pluginName(), LegacySource::cases())],
            ['names' => \Doctrine\DBAL\ArrayParameterType::STRING]
        );

        $states = [];
        foreach ($rows as $row) {
            $states[$row['name']] = [
                'active' => (bool) $row['active'],
                'installed' => $row['installed_at'] !== null,
            ];
        }

        return $states;
    }

    private function findSource(string $pluginName): ?LegacySource
    {
        foreach (LegacySource::cases() as $source) {
            if ($source->pluginName() === $pluginName) {
                return $source;
            }
        }

        return null;
    }
}
