<?php
declare(strict_types=1);

namespace Beehexa\HexaSyncMetrics\Controller\Adminhtml\Dashboard;

use Magento\Backend\App\Action;
use Magento\Framework\View\Result\PageFactory;
use Magento\Framework\View\Result\Page;

/**
 * Dashboard Index Controller
 */
class Index extends Action
{
    const ADMIN_RESOURCE = 'Beehexa_HexaSyncMetrics::dashboard';

    private PageFactory $pageFactory;

    public function __construct(
        Action\Context $context,
        PageFactory $pageFactory
    ) {
        parent::__construct($context);
        $this->pageFactory = $pageFactory;
    }

    /**
     * Execute action
     */
    public function execute(): Page
    {
        $resultPage = $this->pageFactory->create();
        $resultPage->getConfig()->getTitle()->prepend(__('HexaSync Dashboard'));
        return $resultPage;
    }
}
