<?php
declare(strict_types=1);

namespace Beehexa\HexaSyncMetrics\Model\Calculator;

use Magento\Framework\App\ResourceConnection;
use Psr\Log\LoggerInterface;

class SyncMetricsCalculator
{
    private ResourceConnection $resourceConnection;
    private LoggerInterface $logger;

    public function __construct(
        ResourceConnection $resourceConnection,
        LoggerInterface $logger
    ) {
        $this->resourceConnection = $resourceConnection;
        $this->logger = $logger;
    }

    public function getSummary(): array
    {
        return [
            'errors_24h' => $this->getSyncErrorsLast24Hours(),
            'pending_tasks' => $this->getPendingSyncTasksCount(),
            'failed_tasks' => $this->getFailedSyncTasksCount(),
            'high_retry_tasks' => $this->getHighRetryTasksCount(),
            'success_rate' => $this->getSyncSuccessRate(),
            'stale_pending_2h' => $this->getStalePendingTasksCount(2),
            'stale_pending_24h' => $this->getStalePendingTasksCount(24),
            'total_logs_24h' => $this->getLogVolumeLastHours(24),
            'missing_task_id_logs_24h' => $this->getMissingTaskIdLogsCount(24),
        ];
    }

    public function getSyncErrorsLast24Hours(): int
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');
            $from = date('Y-m-d H:i:s', strtotime('-24 hours'));

            $query = $connection->select()
                ->from(['l' => $logTable], ['COUNT(*)'])
                ->where('l.error IS NOT NULL')
                ->where('l.error != ?', '')
                ->where('l.created_at >= ?', $from);

            return (int)$connection->fetchOne($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getSyncErrorsLast24Hours: ' . $e->getMessage());
            return 0;
        }
    }

    public function getPendingSyncTasksCount(): int
    {
        return $this->countDistinctTasksByStatus(['pending', 'processing', 'retry']);
    }

    public function getFailedSyncTasksCount(): int
    {
        return $this->countDistinctTasksByStatus(['failed', 'error']);
    }

    public function getHighRetryTasksCount(): int
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');

            $query = $connection->select()
                ->from(['l' => $logTable], ['COUNT(*)'])
                ->where('l.retry_count > ?', 3);

            return (int)$connection->fetchOne($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getHighRetryTasksCount: ' . $e->getMessage());
            return 0;
        }
    }

    public function getSyncSuccessRate(): float
    {
        try {
            $success = $this->countDistinctTasksByStatus(['success']);
            $failed = $this->countDistinctTasksByStatus(['failed', 'error']);
            $pending = $this->countDistinctTasksByStatus(['pending', 'processing', 'retry']);
            $total = $success + $failed + $pending;

            if ($total === 0) {
                return 0.0;
            }

            return round(($success / $total) * 100, 2);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getSyncSuccessRate: ' . $e->getMessage());
            return 0.0;
        }
    }

    public function getTopErrorMessages(int $limit = 10): array
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');

            $query = $connection->select()
                ->from(['l' => $logTable], ['error', 'count' => 'COUNT(*)'])
                ->where('l.error IS NOT NULL')
                ->where('l.error != ?', '')
                ->group('l.error')
                ->order('count DESC')
                ->limit($limit);

            return $connection->fetchAll($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getTopErrorMessages: ' . $e->getMessage());
            return [];
        }
    }

    public function getRecentFailedTasks(int $limit = 10): array
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');

            $query = $connection->select()
                ->from(['l' => $logTable], ['task_id', 'task_name', 'profile_name', 'action_type', 'error', 'retry_count', 'created_at'])
                ->where('l.task_status IN (?)', ['failed', 'error'])
                ->order('l.created_at DESC')
                ->limit($limit);

            return $connection->fetchAll($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getRecentFailedTasks: ' . $e->getMessage());
            return [];
        }
    }

    public function getTaskStatusSummary(int $hours = 24): array
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');
            $from = date('Y-m-d H:i:s', strtotime('-' . $hours . ' hours'));

            $query = $connection->select()
                ->from(['l' => $logTable], ['task_status', 'count' => 'COUNT(*)'])
                ->where('l.created_at >= ?', $from)
                ->group('l.task_status')
                ->order('count DESC');

            return $connection->fetchAll($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getTaskStatusSummary: ' . $e->getMessage());
            return [];
        }
    }

    public function getStalePendingTasksCount(int $hours = 2): int
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');
            $before = date('Y-m-d H:i:s', strtotime('-' . $hours . ' hours'));

            $query = $connection->select()
                ->from(['l' => $logTable], ['COUNT(DISTINCT l.task_id)'])
                ->where('l.task_status IN (?)', ['pending', 'processing', 'retry'])
                ->where('l.created_at <= ?', $before)
                ->where('l.task_id IS NOT NULL')
                ->where('l.task_id != ?', '');

            return (int)$connection->fetchOne($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getStalePendingTasksCount: ' . $e->getMessage());
            return 0;
        }
    }

    public function getLogVolumeLastHours(int $hours = 24): int
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');
            $from = date('Y-m-d H:i:s', strtotime('-' . $hours . ' hours'));

            $query = $connection->select()
                ->from(['l' => $logTable], ['COUNT(*)'])
                ->where('l.created_at >= ?', $from);

            return (int)$connection->fetchOne($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getLogVolumeLastHours: ' . $e->getMessage());
            return 0;
        }
    }

    public function getTopFailedProfiles(int $limit = 10): array
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');

            $query = $connection->select()
                ->from(['l' => $logTable], ['profile_name', 'count' => 'COUNT(*)'])
                ->where('l.task_status IN (?)', ['failed', 'error'])
                ->group('l.profile_name')
                ->order('count DESC')
                ->limit($limit);

            return $connection->fetchAll($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getTopFailedProfiles: ' . $e->getMessage());
            return [];
        }
    }

    public function getTopFailedActionTypes(int $limit = 10): array
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');

            $query = $connection->select()
                ->from(['l' => $logTable], ['action_type', 'count' => 'COUNT(*)'])
                ->where('l.task_status IN (?)', ['failed', 'error'])
                ->group('l.action_type')
                ->order('count DESC')
                ->limit($limit);

            return $connection->fetchAll($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getTopFailedActionTypes: ' . $e->getMessage());
            return [];
        }
    }

    public function getTopFailedTaskNames(int $limit = 10): array
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');

            $query = $connection->select()
                ->from(['l' => $logTable], ['task_name', 'count' => 'COUNT(*)'])
                ->where('l.task_status IN (?)', ['failed', 'error'])
                ->group('l.task_name')
                ->order('count DESC')
                ->limit($limit);

            return $connection->fetchAll($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getTopFailedTaskNames: ' . $e->getMessage());
            return [];
        }
    }

    public function getRetryDistribution(): array
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');

            $query = $connection->select()
                ->from([
                    'l' => $logTable,
                ], [
                    'retry_bucket' => 'CASE
                        WHEN COALESCE(l.retry_count, 0) = 0 THEN "0"
                        WHEN l.retry_count BETWEEN 1 AND 2 THEN "1-2"
                        WHEN l.retry_count BETWEEN 3 AND 5 THEN "3-5"
                        ELSE "6+"
                    END',
                    'count' => 'COUNT(*)',
                ])
                ->group('retry_bucket')
                ->order('count DESC');

            return $connection->fetchAll($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getRetryDistribution: ' . $e->getMessage());
            return [];
        }
    }

    public function getMissingTaskIdLogsCount(int $hours = 24): int
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');
            $from = date('Y-m-d H:i:s', strtotime('-' . $hours . ' hours'));

            $query = $connection->select()
                ->from(['l' => $logTable], ['COUNT(*)'])
                ->where('l.created_at >= ?', $from)
                ->where('l.task_id IS NULL OR l.task_id = ?', '');

            return (int)$connection->fetchOne($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync getMissingTaskIdLogsCount: ' . $e->getMessage());
            return 0;
        }
    }

    private function countDistinctTasksByStatus(array $statuses): int
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');

            $query = $connection->select()
                ->from(['l' => $logTable], ['COUNT(DISTINCT l.task_id)'])
                ->where('l.task_status IN (?)', $statuses)
                ->where('l.task_id IS NOT NULL')
                ->where('l.task_id != ?', '');

            return (int)$connection->fetchOne($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Sync countDistinctTasksByStatus: ' . $e->getMessage());
            return 0;
        }
    }
}

