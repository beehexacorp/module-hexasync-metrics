<?php
declare(strict_types=1);

namespace Beehexa\HexaSyncMetrics\Model\Calculator;

use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\ResourceConnection;
use Magento\Sales\Api\OrderRepositoryInterface;
use Psr\Log\LoggerInterface;

class OrderMetricsCalculator
{
    private OrderRepositoryInterface $orderRepository;
    private SearchCriteriaBuilder $searchCriteriaBuilder;
    private ResourceConnection $resourceConnection;
    private LoggerInterface $logger;

    public function __construct(
        OrderRepositoryInterface $orderRepository,
        SearchCriteriaBuilder $searchCriteriaBuilder,
        ResourceConnection $resourceConnection,
        LoggerInterface $logger
    ) {
        $this->orderRepository = $orderRepository;
        $this->searchCriteriaBuilder = $searchCriteriaBuilder;
        $this->resourceConnection = $resourceConnection;
        $this->logger = $logger;
    }

    public function getSummary(): array
    {
        return [
            'incomplete' => $this->getIncompleteOrdersCount(),
            'unsynced' => $this->getUnsyncedOrdersCount(),
            'old_incomplete' => $this->getOldIncompleteOrdersCount(),
        ];
    }

    public function getIncompleteOrdersCount(): int
    {
        try {
            $criteria = $this->searchCriteriaBuilder
                ->addFilter('status', ['pending', 'processing', 'holded', 'payment_review'], 'in')
                ->create();

            return (int)$this->orderRepository->getList($criteria)->getTotalCount();
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Order getIncompleteOrdersCount: ' . $e->getMessage());
            return 0;
        }
    }

    public function getUnsyncedOrdersCount(): int
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $orderTable = $this->resourceConnection->getTableName('sales_order');
            $logTable = $this->resourceConnection->getTableName('beehexa_hexasync_log');

            $query = $connection->select()
                ->from(['o' => $orderTable], ['COUNT(DISTINCT o.entity_id)'])
                ->where('o.status NOT IN (?)', ['canceled', 'closed', 'complete'])
                ->where(
                    'NOT EXISTS (
                        SELECT 1
                        FROM ' . $logTable . ' l
                        WHERE l.task_status = ?
                          AND (
                            l.reference_info = CAST(o.entity_id AS CHAR)
                            OR l.reference_info = o.increment_id
                          )
                    )',
                    'success'
                );

            return (int)$connection->fetchOne($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Order getUnsyncedOrdersCount: ' . $e->getMessage());
            return 0;
        }
    }

    public function getOldIncompleteOrdersCount(): int
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $orderTable = $this->resourceConnection->getTableName('sales_order');
            $threeMonthsAgo = date('Y-m-d H:i:s', strtotime('-3 months'));

            $query = $connection->select()
                ->from(['o' => $orderTable], ['COUNT(*)'])
                ->where('o.status NOT IN (?)', ['complete', 'canceled', 'closed'])
                ->where('o.created_at < ?', $threeMonthsAgo);

            return (int)$connection->fetchOne($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Order getOldIncompleteOrdersCount: ' . $e->getMessage());
            return 0;
        }
    }
}

