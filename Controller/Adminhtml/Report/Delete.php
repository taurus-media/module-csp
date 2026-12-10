<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Controller\Adminhtml\Report;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Taurus\Csp\Model\ResourceModel\Report as ReportResource;

class Delete extends Action implements HttpPostActionInterface
{
    const ADMIN_RESOURCE = 'Taurus_Csp::report';

    /**
     * @var ReportResource
     */
    private ReportResource $reportResource;

    /**
     * @param Context $context
     * @param ReportResource $reportResource
     */
    public function __construct(Context $context, ReportResource $reportResource)
    {
        parent::__construct($context);
        $this->reportResource = $reportResource;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $ids = [(int)$this->getRequest()->getParam('id')];
        $this->reportResource->deleteByIds($ids);
        $this->messageManager->addSuccessMessage(__('The report has been deleted.'));

        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
