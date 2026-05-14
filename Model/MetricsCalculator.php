<?php
declare(strict_types=1);

namespace Beehexa\HexaSyncMetrics\Model;

use Beehexa\HexaSyncMetrics\Model\Calculator\OrderMetricsCalculator;
use Beehexa\HexaSyncMetrics\Model\Calculator\ProductMetricsCalculator;
use Beehexa\HexaSyncMetrics\Model\Calculator\SyncMetricsCalculator;
use Beehexa\HexaSyncMetrics\Model\MetricsSnapshotManager;

class MetricsCalculator
{
    private OrderMetricsCalculator $orderMetrics;
    private ProductMetricsCalculator $productMetrics;
    private SyncMetricsCalculator $syncMetrics;
    private MetricsSnapshotManager $metricsSnapshotManager;

    public function __construct(
        OrderMetricsCalculator $orderMetrics,
        ProductMetricsCalculator $productMetrics,
        SyncMetricsCalculator $syncMetrics,
        MetricsSnapshotManager $metricsSnapshotManager
    ) {
        $this->orderMetrics = $orderMetrics;
        $this->productMetrics = $productMetrics;
        $this->syncMetrics = $syncMetrics;
        $this->metricsSnapshotManager = $metricsSnapshotManager;
    }

    public function getAllMetrics(): array
    {
        return [
            'orders' => $this->getOrderMetrics(),
            'products' => $this->getProductMetrics(),
            'sync' => $this->getSyncMetrics(),
        ];
    }

    public function getOrderMetrics(): array
    {
        return $this->orderMetrics->getSummary();
    }

    public function getProductMetrics(): array
    {
        return $this->productMetrics->getSummary();
    }

    public function getSyncMetrics(): array
    {
        return $this->syncMetrics->getSummary();
    }

    // Backward-compatible API used by blocks/templates
    public function getIncompleteOrdersCount(): int
    {
        return $this->orderMetrics->getIncompleteOrdersCount();
    }

    public function getIncompleteOrdersDetails(int $limit = 50): array
    {
        return $this->orderMetrics->getIncompleteOrdersDetails($limit);
    }

    public function getUnsyncedOrdersCount(): int
    {
        return $this->orderMetrics->getUnsyncedOrdersCount();
    }

    public function getOldIncompleteOrdersCount(): int
    {
        return $this->orderMetrics->getOldIncompleteOrdersCount();
    }

    public function getNegativeQtyProductsCount(): int
    {
        return $this->productMetrics->getNegativeQtyProductsCount();
    }

    public function getDuplicateSkuProductsCount(): int
    {
        return $this->productMetrics->getDuplicateSkuProductsCount();
    }

    public function getNegativePriceProductsCount(): int
    {
        return $this->productMetrics->getNegativePriceProductsCount();
    }

    public function getOversoldRiskProductsCount(): int
    {
        return $this->productMetrics->getOversoldRiskProductsCount();
    }

    public function getSyncErrorsLast24Hours(): int
    {
        return $this->syncMetrics->getSyncErrorsLast24Hours();
    }

    public function getPendingSyncTasksCount(): int
    {
        return $this->syncMetrics->getPendingSyncTasksCount();
    }

    public function getFailedSyncTasksCount(): int
    {
        return $this->syncMetrics->getFailedSyncTasksCount();
    }

    public function getHighRetryTasksCount(): int
    {
        return $this->syncMetrics->getHighRetryTasksCount();
    }

    public function getSyncSuccessRate(): float
    {
        return $this->syncMetrics->getSyncSuccessRate();
    }

    public function getTopErrorMessages(int $limit = 10): array
    {
        return $this->syncMetrics->getTopErrorMessages($limit);
    }

    public function getRecentFailedTasks(int $limit = 10): array
    {
        return $this->syncMetrics->getRecentFailedTasks($limit);
    }

    public function getTaskStatusSummary(int $hours = 24): array
    {
        return $this->syncMetrics->getTaskStatusSummary($hours);
    }

    public function getStalePendingTasksCount(int $hours = 2): int
    {
        return $this->syncMetrics->getStalePendingTasksCount($hours);
    }

    public function getLogVolumeLastHours(int $hours = 24): int
    {
        return $this->syncMetrics->getLogVolumeLastHours($hours);
    }

    public function getTopFailedProfiles(int $limit = 10): array
    {
        return $this->syncMetrics->getTopFailedProfiles($limit);
    }

    public function getTopFailedActionTypes(int $limit = 10): array
    {
        return $this->syncMetrics->getTopFailedActionTypes($limit);
    }

    public function getTopFailedTaskNames(int $limit = 10): array
    {
        return $this->syncMetrics->getTopFailedTaskNames($limit);
    }

    public function getRetryDistribution(): array
    {
        return $this->syncMetrics->getRetryDistribution();
    }

    public function getMissingTaskIdLogsCount(int $hours = 24): int
    {
        return $this->syncMetrics->getMissingTaskIdLogsCount($hours);
    }

    public function captureDailySnapshot(?string $snapshotDate = null): void
    {
        $this->metricsSnapshotManager->captureDailySnapshot($snapshotDate);
    }

    public function getMetricTrend(string $metricCode, int $days = 7): array
    {
        return $this->metricsSnapshotManager->getMetricTrend($metricCode, $days);
    }

    public function getTrendSet(array $metricCodes, int $days = 7): array
    {
        return $this->metricsSnapshotManager->getTrendSet($metricCodes, $days);
    }
}

