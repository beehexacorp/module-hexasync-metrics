<?php
declare(strict_types=1);

namespace Beehexa\HexaSyncMetrics\Block\Adminhtml\Reports;

use Beehexa\HexaSyncMetrics\Model\MetricsCalculator;
use Magento\Backend\Block\Template;

class Index extends Template
{
    /**
     * Keep constructor type-safe, but avoid stale IDE index false positives on dynamic refresh.
     *
     * @var MetricsCalculator
     */
    private $metricsCalculator;

    public function __construct(
        Template\Context $context,
        MetricsCalculator $metricsCalculator,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->metricsCalculator = $metricsCalculator;
    }

    public function getOrderMetrics(): array
    {
        return [
            'incomplete' => $this->metricsCalculator->getIncompleteOrdersCount(),
            'unsynced' => $this->metricsCalculator->getUnsyncedOrdersCount(),
            'old_incomplete' => $this->metricsCalculator->getOldIncompleteOrdersCount(),
        ];
    }

    public function getIncompleteOrdersDetails(int $limit = 50): array
    {
        return $this->metricsCalculator->getIncompleteOrdersDetails($limit);
    }

    public function getOrderViewUrl(int $orderId): string
    {
        return $this->getUrl('sales/order/view', ['order_id' => $orderId]);
    }

    public function getProductMetrics(): array
    {
        return [
            'negative_qty' => $this->metricsCalculator->getNegativeQtyProductsCount(),
            'duplicate_sku' => $this->metricsCalculator->getDuplicateSkuProductsCount(),
            'negative_price' => $this->metricsCalculator->getNegativePriceProductsCount(),
            'oversold_risk' => $this->metricsCalculator->getOversoldRiskProductsCount(),
        ];
    }

    public function getSyncMetrics(): array
    {
        return $this->metricsCalculator->getSyncMetrics();
    }

    public function getTopErrorMessages(int $limit = 10): array
    {
        return $this->metricsCalculator->getTopErrorMessages($limit);
    }

    public function getRecentFailedTasks(int $limit = 10): array
    {
        return $this->metricsCalculator->getRecentFailedTasks($limit);
    }

    public function getTaskStatusSummary(int $hours = 24): array
    {
        return $this->metricsCalculator->getTaskStatusSummary($hours);
    }

    public function getTopFailedProfiles(int $limit = 10): array
    {
        return $this->metricsCalculator->getTopFailedProfiles($limit);
    }

    public function getTopFailedActionTypes(int $limit = 10): array
    {
        return $this->metricsCalculator->getTopFailedActionTypes($limit);
    }

    public function getTopFailedTaskNames(int $limit = 10): array
    {
        return $this->metricsCalculator->getTopFailedTaskNames($limit);
    }

    public function getRetryDistribution(): array
    {
        return $this->metricsCalculator->getRetryDistribution();
    }

    public function getMissingTaskIdLogsCount(int $hours = 24): int
    {
        return $this->metricsCalculator->getMissingTaskIdLogsCount($hours);
    }
}

