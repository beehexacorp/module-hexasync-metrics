<?php
declare(strict_types=1);

namespace Beehexa\HexaSyncMetrics\Console\Command;

use Beehexa\HexaSyncMetrics\Model\MetricsSnapshotManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class CaptureSnapshotCommand extends Command
{
    private const OPTION_DATE = 'date';

    private MetricsSnapshotManager $snapshotManager;

    public function __construct(MetricsSnapshotManager $snapshotManager)
    {
        parent::__construct();
        $this->snapshotManager = $snapshotManager;
    }

    protected function configure(): void
    {
        $this->setName('beehexa:metrics:snapshot:capture')
            ->setDescription('Capture HexaSync metrics snapshot for a specific date or today')
            ->addOption(
                self::OPTION_DATE,
                null,
                InputOption::VALUE_OPTIONAL,
                'Snapshot date in YYYY-MM-DD format. Default: today.'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $date = $input->getOption(self::OPTION_DATE);
        $date = is_string($date) && $date !== '' ? $date : null;

        if ($date !== null && !$this->isValidDate($date)) {
            $output->writeln('<error>Invalid --date format. Use YYYY-MM-DD.</error>');
            return Command::INVALID;
        }

        $this->snapshotManager->captureDailySnapshot($date);
        $output->writeln('<info>Metrics snapshot captured for ' . ($date ?? date('Y-m-d')) . '.</info>');

        return Command::SUCCESS;
    }

    private function isValidDate(string $date): bool
    {
        $dt = \DateTime::createFromFormat('Y-m-d', $date);
        return $dt instanceof \DateTime && $dt->format('Y-m-d') === $date;
    }
}

