<?php declare(strict_types=1);

namespace Tinect\StorefrontLoginMethods\Legacy\Command;

use Shopware\Core\Framework\Context;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Tinect\StorefrontLoginMethods\Legacy\LegacyDataImporter;
use Tinect\StorefrontLoginMethods\Legacy\LegacyPluginGuard;
use Tinect\StorefrontLoginMethods\Legacy\LegacySource;

#[AsCommand(
    name: 'tinect-login:legacy:import',
    description: 'Shows or copies the data of the single plugins TinectPasskeys, TinectOAuth2StorefrontLogin and shopware6-two-factor-auth',
)]
class LegacyImportCommand extends Command
{
    public function __construct(
        private readonly LegacyDataImporter $importer,
        private readonly LegacyPluginGuard $guard,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('sources', InputArgument::IS_ARRAY, 'Sources to copy: ' . implode(', ', array_map(static fn (LegacySource $source): string => $source->value, LegacySource::cases())) . '. Without, all sources that were not copied yet.')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Empty the own tables of the given sources and copy their data again. Data added since the last copy is lost.')
            ->addOption('status', null, InputOption::VALUE_NONE, 'Only show what was copied and which single plugins are still installed');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($input->getOption('status')) {
            $this->showStatus($io);

            return self::SUCCESS;
        }

        $this->guard->assertNoneActive();

        /** @var list<string> $names */
        $names = $input->getArgument('sources');
        $force = (bool) $input->getOption('force');
        $sources = $names === [] ? LegacySource::cases() : array_map(LegacySource::from(...), $names);

        if ($force) {
            if ($names === []) {
                $io->error('Name the sources to copy again with --force.');

                return self::INVALID;
            }

            if (!$io->confirm('The own tables of these sources are emptied and copied again, data added since the last copy is lost. Continue?', false)) {
                return self::FAILURE;
            }
        }

        $context = Context::createCLIContext();
        foreach ($sources as $source) {
            $counts = $this->importer->import($source, $force, $context);
            if ($counts === null) {
                $io->writeln(\sprintf('%s: nothing to copy (no data, or copied before; use --force to copy again)', $source->label()));

                continue;
            }

            $io->writeln(\sprintf('%s: copied', $source->label()));
            $io->listing(array_map(static fn (string $table, int $count): string => $table . ': ' . $count, array_keys($counts), $counts));
        }

        return self::SUCCESS;
    }

    private function showStatus(SymfonyStyle $io): void
    {
        $installed = $this->guard->getInstalled();
        $active = $this->guard->getActive();

        $rows = [];
        foreach (LegacySource::cases() as $source) {
            $rows[] = [
                $source->value,
                $source->pluginName(),
                $this->importer->hasData($source) ? 'yes' : 'no',
                $this->importer->getImportedAt($source) ?? '-',
                \in_array($source, $active, true) ? 'active' : (\in_array($source, $installed, true) ? 'installed' : '-'),
            ];
        }

        $io->table(['Source', 'Plugin', 'Data found', 'Copied at', 'Plugin state'], $rows);
    }
}
