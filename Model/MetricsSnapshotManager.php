<?php
declare(strict_types=1);

namespace Beehexa\HexaSyncMetrics\Model;

use Beehexa\HexaSyncMetrics\Model\Calculator\OrderMetricsCalculator;
use Beehexa\HexaSyncMetrics\Model\Calculator\ProductMetricsCalculator;
use Beehexa\HexaSyncMetrics\Model\Calculator\SyncMetricsCalculator;
use Magento\Framework\App\ResourceConnection;
use Psr\Log\LoggerInterface;

class MetricsSnapshotManager
{
    private const TABLE = 'beehexa_hexasync_metric_snapshot';

    private ResourceConnection $resourceConnection;
    private OrderMetricsCalculator $orderMetricsCalculator;
    private ProductMetricsCalculator $productMetricsCalculator;
    private SyncMetricsCalculator $syncMetricsCalculator;
    private LoggerInterface $logger;

    public function __construct(
        ResourceConnection $resourceConnection,
        OrderMetricsCalculator $orderMetricsCalculator,
        ProductMetricsCalculator $productMetricsCalculator,
        SyncMetricsCalculator $syncMetricsCalculator,
        LoggerInterface $logger
    ) {
        $this->resourceConnection = $resourceConnection;
        $this->orderMetricsCalculator = $orderMetricsCalculator;
        $this->productMetricsCalculator = $productMetricsCalculator;
        $this->syncMetricsCalculator = $syncMetricsCalculator;
        $this->logger = $logger;
    }

    public function captureDailySnapshot(?string $snapshotDate = null): void
    {
        $date = $snapshotDate ?: date('Y-m-d');
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName(self::TABLE);

        try {
            $metrics = $this->getAllMetricValuesForSnapshot();
            $rows = [];
            foreach ($metrics as $metricCode => $metricValue) {
                $rows[] = [
                    'snapshot_date' => $date,
                    'metric_code' => $metricCode,
                    'metric_value' => (float)$metricValue,
                ];
            }

            if ($rows) {
                $connection->insertOnDuplicate($table, $rows, ['metric_value']);
            }
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics captureDailySnapshot: ' . $e->getMessage());
        }
    }

    public function pruneOldSnapshots(int $daysToKeep = 400): void
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $table = $this->resourceConnection->getTableName(self::TABLE);
            $beforeDate = date('Y-m-d', strtotime('-' . $daysToKeep . ' days'));
            $connection->delete($table, ['snapshot_date < ?' => $beforeDate]);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics pruneOldSnapshots: ' . $e->getMessage());
        }
    }

    public function getMetricTrend(string $metricCode, int $days = 7): array
    {
        $days = max(2, $days);
        $connection = $this->resourceConnection->getConnection();
        $table = $this->resourceConnection->getTableName(self::TABLE);
        $fromDate = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

        try {
            $query = $connection->select()
                ->from(['s' => $table], ['snapshot_date', 'metric_value'])
                ->where('s.metric_code = ?', $metricCode)
                ->where('s.snapshot_date >= ?', $fromDate)
                ->order('s.snapshot_date ASC');

            $rows = $connection->fetchAll($query);
            if (!$rows) {
                return [
                    'metric_code' => $metricCode,
                    'days' => $days,
                    'current' => null,
                    'baseline' => null,
                    'delta' => null,
                    'delta_percent' => null,
                    'series' => [],
                ];
            }

            $baseline = (float)$rows[0]['metric_value'];
            $current = (float)$rows[count($rows) - 1]['metric_value'];
            $delta = $current - $baseline;
            $deltaPercent = $baseline == 0.0 ? null : round(($delta / $baseline) * 100, 2);

            return [
                'metric_code' => $metricCode,
                'days' => $days,
                'current' => $current,
                'baseline' => $baseline,
                'delta' => $delta,
                'delta_percent' => $deltaPercent,
                'series' => $rows,
            ];
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics getMetricTrend: ' . $e->getMessage());
            return [
                'metric_code' => $metricCode,
                'days' => $days,
                'current' => null,
                'baseline' => null,
                'delta' => null,
                'delta_percent' => null,
                'series' => [],
            ];
        }
    }

    public function getTrendSet(array $metricCodes, int $days = 7): array
    {
        $result = [];
        foreach ($metricCodes as $metricCode) {
            $result[$metricCode] = $this->getMetricTrend((string)$metricCode, $days);
        }

        return $result;
    }

    private function getAllMetricValuesForSnapshot(): array
    {
        $order = $this->orderMetricsCalculator->getSummary();
        $product = $this->productMetricsCalculator->getSummary();
        $sync = $this->syncMetricsCalculator->getSummary();

        return [
            'orders.incomplete' => (float)($order['incomplete'] ?? 0),
            'orders.unsynced' => (float)($order['unsynced'] ?? 0),
            'orders.old_incomplete' => (float)($order['old_incomplete'] ?? 0),

            'products.negative_qty' => (float)($product['negative_qty'] ?? 0),
            'products.duplicate_sku' => (float)($product['duplicate_sku'] ?? 0),
            'products.negative_price' => (float)($product['negative_price'] ?? 0),
            'products.oversold_risk' => (float)($product['oversold_risk'] ?? 0),

            'sync.errors_24h' => (float)($sync['errors_24h'] ?? 0),
            'sync.pending_tasks' => (float)($sync['pending_tasks'] ?? 0),
            'sync.failed_tasks' => (float)($sync['failed_tasks'] ?? 0),
            'sync.high_retry_tasks' => (float)($sync['high_retry_tasks'] ?? 0),
            'sync.success_rate' => (float)($sync['success_rate'] ?? 0),
            'sync.stale_pending_2h' => (float)($sync['stale_pending_2h'] ?? 0),
            'sync.stale_pending_24h' => (float)($sync['stale_pending_24h'] ?? 0),
            'sync.total_logs_24h' => (float)($sync['total_logs_24h'] ?? 0),
            'sync.missing_task_id_logs_24h' => (float)($sync['missing_task_id_logs_24h'] ?? 0),
        ];
    }
}

