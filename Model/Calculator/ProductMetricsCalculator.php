<?php
declare(strict_types=1);

namespace Beehexa\HexaSyncMetrics\Model\Calculator;

use Magento\Framework\App\ResourceConnection;
use Psr\Log\LoggerInterface;

class ProductMetricsCalculator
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
            'negative_qty' => $this->getNegativeQtyProductsCount(),
            'duplicate_sku' => $this->getDuplicateSkuProductsCount(),
            'negative_price' => $this->getNegativePriceProductsCount(),
            'oversold_risk' => $this->getOversoldRiskProductsCount(),
        ];
    }

    public function getNegativeQtyProductsCount(): int
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $stockTable = $this->resourceConnection->getTableName('cataloginventory_stock_item');

            $query = $connection->select()
                ->from(['s' => $stockTable], ['COUNT(DISTINCT s.product_id)'])
                ->where('s.qty < 0');

            return (int)$connection->fetchOne($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Product getNegativeQtyProductsCount: ' . $e->getMessage());
            return 0;
        }
    }

    public function getDuplicateSkuProductsCount(): int
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $productTable = $this->resourceConnection->getTableName('catalog_product_entity');

            $query = $connection->select()
                ->from(['p' => $productTable], ['COUNT(*)'])
                ->where('p.sku IN (SELECT sku FROM ' . $productTable . ' GROUP BY sku HAVING COUNT(*) > 1)');

            return (int)$connection->fetchOne($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Product getDuplicateSkuProductsCount: ' . $e->getMessage());
            return 0;
        }
    }

    public function getNegativePriceProductsCount(): int
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $productTable = $this->resourceConnection->getTableName('catalog_product_entity');
            $decimalTable = $this->resourceConnection->getTableName('catalog_product_entity_decimal');
            $attributeTable = $this->resourceConnection->getTableName('eav_attribute');
            $entityTypeTable = $this->resourceConnection->getTableName('eav_entity_type');

            $priceAttributeId = (int)$connection->fetchOne(
                $connection->select()
                    ->from(['a' => $attributeTable], ['a.attribute_id'])
                    ->joinInner(['t' => $entityTypeTable], 't.entity_type_id = a.entity_type_id', [])
                    ->where('a.attribute_code = ?', 'price')
                    ->where('t.entity_type_code = ?', 'catalog_product')
                    ->limit(1)
            );

            if (!$priceAttributeId) {
                return 0;
            }

            $query = $connection->select()
                ->from(['p' => $productTable], ['COUNT(DISTINCT p.entity_id)'])
                ->joinInner(['d' => $decimalTable], 'd.entity_id = p.entity_id', [])
                ->where('d.attribute_id = ?', $priceAttributeId)
                ->where('d.value < 0');

            return (int)$connection->fetchOne($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Product getNegativePriceProductsCount: ' . $e->getMessage());
            return 0;
        }
    }

    public function getOversoldRiskProductsCount(): int
    {
        try {
            $connection = $this->resourceConnection->getConnection();
            $stockTable = $this->resourceConnection->getTableName('cataloginventory_stock_item');

            $query = $connection->select()
                ->from(['s' => $stockTable], ['COUNT(DISTINCT s.product_id)'])
                ->where('s.qty > 0')
                ->where('s.qty < COALESCE(s.min_sale_qty, 1)');

            return (int)$connection->fetchOne($query);
        } catch (\Throwable $e) {
            $this->logger->error('HexaSyncMetrics Product getOversoldRiskProductsCount: ' . $e->getMessage());
            return 0;
        }
    }
}

