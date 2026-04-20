<?php
declare(strict_types=1);

namespace Beehexa\HexaSyncMetrics\Controller\Adminhtml\Reports;

use Magento\Backend\App\Action;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\View\Result\Page;

/**
 * Order Reports Controller
 */
class Orders extends Action
{
    const ADMIN_RESOURCE = 'Beehexa_HexaSyncMetrics::reports';

    private PageFactory $pageFactory;

    public function __construct(
        Action\Context $context,
        PageFactory $pageFactory
    ) {
        parent::__construct($context);
        $this->pageFactory = $pageFactory;
    }

    public function execute(): Page
    {
        $resultPage = $this->pageFactory->create();
        $resultPage->getConfig()->getTitle()->prepend(__('Order Reports'));
        return $resultPage;
    }
}
