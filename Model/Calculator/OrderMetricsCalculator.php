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

    public function getIncompleteOrdersDetails(int $limit = 50): array
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $orderTable = $this->resourceConnection->getTableName('sales_order');

            $select = $connection->select()
                ->from(['o' => $orderTable], [
                    'entity_id',
                    'increment_id',
                    'status',
                    'state',
                    'created_at',
                    'updated_at',
                    'customer_email',
                    'customer_firstname',
                    'customer_lastname',
                    'grand_total',
                    'base_currency_code',
                ])
                ->where('o.status IN (?)', ['pending', 'processing', 'holded', 'payment_review'])
                ->order('o.created_at DESC')
                ->limit(max(1, $limit));

            $rows = $connection->fetchAll($select);
            $orders = [];

            foreach ($rows as $row) {
                $firstName = trim((string)($row['customer_firstname'] ?? ''));
                $lastName = trim((string)($row['customer_lastname'] ?? ''));
                $customerName = trim($firstName . ' ' . $lastName);

                $orders[] = [
                    'entity_id' => (int)($row['entity_id'] ?? 0),
                    'increment_id' => (string)($row['increment_id'] ?? ''),
                    'status' => (string)($row['status'] ?? ''),
                    'state' => (string)($row['state'] ?? ''),
                    'created_at' => (string)($row['created_at'] ?? ''),
                    'updated_at' => (string)($row['updated_at'] ?? ''),
                    'customer_name' => $customerName !== '' ? $customerName : (string)__('Guest'),
                    'customer_email' => (string)($row['customer_email'] ?? ''),
                    'grand_total' => (float)($row['grand_total'] ?? 0),
                    'base_currency_code' => (string)($row['base_currency_code'] ?? ''),
                ];
            }

            return $orders;
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Order getIncompleteOrdersDetails: ' . $e->getMessage());
            return [];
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

