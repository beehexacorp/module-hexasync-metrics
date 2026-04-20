<?php
declare(strict_types=1);

namespace Beehexa\HexaSyncMetrics\Cron;

use Beehexa\HexaSyncMetrics\Model\MetricsSnapshotManager;

class CaptureMetricsSnapshot
{
    private MetricsSnapshotManager $snapshotManager;

    public function __construct(MetricsSnapshotManager $snapshotManager)
    {
        $this->snapshotManager = $snapshotManager;
    }

    public function execute(): void
    {
        $this->snapshotManager->captureDailySnapshot();
        $this->snapshotManager->pruneOldSnapshots(400);
    }
}

