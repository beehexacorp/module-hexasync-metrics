<?php
declare(strict_types=1);

namespace Beehexa\HexaSyncMetrics\Block\Adminhtml\Dashboard;

use Beehexa\HexaSyncMetrics\Model\MetricsCalculator;
use Magento\Backend\Block\Template;

class Index extends Template
{
    protected $_template = 'Beehexa_HexaSyncMetrics::dashboard/index.phtml';

    private MetricsCalculator $metricsCalculator;

    public function __construct(
        Template\Context $context,
        MetricsCalculator $metricsCalculator,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->metricsCalculator = $metricsCalculator;
    }

    /**
     * Lấy tất cả metrics
     */
    public function getAllMetrics(): array
    {
        return $this->metricsCalculator->getAllMetrics();
    }

    /**
     * Lấy order metrics
     */
    public function getOrderMetrics(): array
    {
        return $this->metricsCalculator->getOrderMetrics();
    }

    /**
     * Lấy product metrics
     */
    public function getProductMetrics(): array
    {
        return $this->metricsCalculator->getProductMetrics();
    }

    /**
     * Lấy sync metrics
     */
    public function getSyncMetrics(): array
    {
        return $this->metricsCalculator->getSyncMetrics();
    }

    /**
     * Lấy top error messages
     */
    public function getTopErrorMessages(int $limit = 5): array
    {
        return $this->metricsCalculator->getTopErrorMessages($limit);
    }

    public function getDashboardCards(): array
    {
        $order = $this->getOrderMetrics();
        $product = $this->getProductMetrics();
        $sync = $this->getSyncMetrics();

        return [
            $this->buildCard('orders.incomplete', 'Orders not completed', (float)($order['incomplete'] ?? 0), 'beehexa_hexasync_metrics/reports/orders', 'orders-not-completed'),
            $this->buildCard('orders.unsynced', 'Orders not synced', (float)($order['unsynced'] ?? 0), 'beehexa_hexasync_metrics/reports/orders', 'orders-not-synced'),
            $this->buildCard('orders.old_incomplete', 'Open orders older than 3 months', (float)($order['old_incomplete'] ?? 0), 'beehexa_hexasync_metrics/reports/orders', 'orders-open-over-3-months'),

            $this->buildCard('products.negative_qty', 'Products with negative qty', (float)($product['negative_qty'] ?? 0), 'beehexa_hexasync_metrics/reports/products', 'products-negative-qty'),
            $this->buildCard('products.duplicate_sku', 'Duplicate SKU records', (float)($product['duplicate_sku'] ?? 0), 'beehexa_hexasync_metrics/reports/products', 'products-duplicate-sku'),
            $this->buildCard('products.negative_price', 'Products with negative price', (float)($product['negative_price'] ?? 0), 'beehexa_hexasync_metrics/reports/products', 'products-negative-price'),
            $this->buildCard('products.oversold_risk', 'Products at oversold risk', (float)($product['oversold_risk'] ?? 0), 'beehexa_hexasync_metrics/reports/products', 'products-oversold-risk'),

            $this->buildCard('sync.errors_24h', 'Sync errors (24h)', (float)($sync['errors_24h'] ?? 0), 'beehexa_hexasync_metrics/reports/sync', 'top-error-messages'),
            $this->buildCard('sync.pending_tasks', 'Pending sync tasks', (float)($sync['pending_tasks'] ?? 0), 'beehexa_hexasync_metrics/reports/sync', 'task-status-breakdown'),
            $this->buildCard('sync.failed_tasks', 'Failed sync tasks', (float)($sync['failed_tasks'] ?? 0), 'beehexa_hexasync_metrics/reports/sync', 'recent-failed-tasks'),
            $this->buildCard('sync.high_retry_tasks', 'Tasks with retry > 3', (float)($sync['high_retry_tasks'] ?? 0), 'beehexa_hexasync_metrics/reports/sync', 'retry-distribution'),
            $this->buildCard('sync.success_rate', 'Sync success rate (%)', (float)($sync['success_rate'] ?? 0), 'beehexa_hexasync_metrics/reports/sync', 'task-status-breakdown', true),
        ];
    }

    public function getCardTrends(array $cards, int $days): array
    {
        $metricCodes = array_column($cards, 'code');
        return $this->metricsCalculator->getTrendSet($metricCodes, $days);
    }

    public function formatTrendBadge(array $trend, bool $isPercent = false): string
    {
        if (!isset($trend['delta']) || $trend['delta'] === null) {
            return 'n/a';
        }

        $delta = (float)$trend['delta'];
        $prefix = $delta > 0 ? '+' : '';
        $value = $isPercent ? round($delta, 2) . ' pp' : (string)round($delta, 2);
        return $prefix . $value;
    }

    public function getSparklineBars(array $trend, int $maxBars = 12): array
    {
        $series = $trend['series'] ?? [];
        if (!$series) {
            return [];
        }

        $series = array_slice($series, -$maxBars);
        $values = array_map(static fn(array $item): float => (float)($item['metric_value'] ?? 0), $series);

        $min = min($values);
        $max = max($values);
        $range = max(0.00001, $max - $min);

        $bars = [];
        foreach ($values as $value) {
            $normalized = ($value - $min) / $range;
            $height = 20 + (int)round($normalized * 80);
            $bars[] = [
                'height' => $height,
                'value' => $value,
            ];
        }

        return $bars;
    }

    private function buildCard(
        string $code,
        string $label,
        float $value,
        string $route,
        string $anchor,
        bool $isPercent = false
    ): array {
        return [
            'code' => $code,
            'label' => $label,
            'value' => $value,
            'url' => $this->getUrl($route) . '#' . $anchor,
            'severity' => $this->resolveSeverity($code, $value),
            'is_percent' => $isPercent,
        ];
    }

    private function resolveSeverity(string $metricCode, float $value): string
    {
        $configMap = [
            'orders.incomplete' => ['warn' => 'orders_incomplete_warn', 'critical' => 'orders_incomplete_critical', 'inverse' => false],
            'orders.unsynced' => ['warn' => 'orders_unsynced_warn', 'critical' => 'orders_unsynced_critical', 'inverse' => false],
            'orders.old_incomplete' => ['warn' => 'orders_old_incomplete_warn', 'critical' => 'orders_old_incomplete_critical', 'inverse' => false],
            'products.negative_qty' => ['warn' => 'products_negative_qty_warn', 'critical' => 'products_negative_qty_critical', 'inverse' => false],
            'products.duplicate_sku' => ['warn' => 'products_duplicate_sku_warn', 'critical' => 'products_duplicate_sku_critical', 'inverse' => false],
            'products.negative_price' => ['warn' => 'products_negative_price_warn', 'critical' => 'products_negative_price_critical', 'inverse' => false],
            'products.oversold_risk' => ['warn' => 'products_oversold_risk_warn', 'critical' => 'products_oversold_risk_critical', 'inverse' => false],
            'sync.errors_24h' => ['warn' => 'sync_errors_24h_warn', 'critical' => 'sync_errors_24h_critical', 'inverse' => false],
            'sync.pending_tasks' => ['warn' => 'sync_pending_tasks_warn', 'critical' => 'sync_pending_tasks_critical', 'inverse' => false],
            'sync.failed_tasks' => ['warn' => 'sync_failed_tasks_warn', 'critical' => 'sync_failed_tasks_critical', 'inverse' => false],
            'sync.high_retry_tasks' => ['warn' => 'sync_high_retry_tasks_warn', 'critical' => 'sync_high_retry_tasks_critical', 'inverse' => false],
            'sync.success_rate' => ['warn' => 'sync_success_rate_warn', 'critical' => 'sync_success_rate_critical', 'inverse' => true],
        ];

        $cfg = $configMap[$metricCode] ?? ['warn' => null, 'critical' => null, 'inverse' => false];
        $warn = $this->getThresholdValue((string)$cfg['warn'], 1.0);
        $critical = $this->getThresholdValue((string)$cfg['critical'], 10.0);
        $inverse = (bool)$cfg['inverse'];

        if ($inverse) {
            if ($value <= $critical) {
                return 'critical';
            }
            if ($value <= $warn) {
                return 'warning';
            }
            return 'ok';
        }

        if ($value >= $critical) {
            return 'critical';
        }
        if ($value >= $warn) {
            return 'warning';
        }

        return 'ok';
    }

    private function getThresholdValue(string $fieldCode, float $fallback): float
    {
        if ($fieldCode === '') {
            return $fallback;
        }

        $path = 'beehexa_hexasync_metrics/thresholds/' . $fieldCode;
        $raw = (string)$this->_scopeConfig->getValue($path);
        if ($raw === '' || !is_numeric($raw)) {
            return $fallback;
        }

        return (float)$raw;
    }
}

