<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Controller\Adminhtml\Report;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Ui\Component\MassAction\Filter;
use Taurus\Csp\Model\ResourceModel\Report\CollectionFactory;
use Taurus\Csp\Model\ResourceModel\Report as ReportResource;

class MassDelete extends Action implements HttpPostActionInterface
{
    const ADMIN_RESOURCE = 'Taurus_Csp::report';

    /**
     * @var Filter
     */
    private Filter $filter;

    /**
     * @var CollectionFactory
     */
    private CollectionFactory $collectionFactory;

    /**
     * @var ReportResource
     */
    private ReportResource $reportResource;

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param ReportResource $reportResource
     */
    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory,
        ReportResource $reportResource
    ) {
        parent::__construct($context);
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
        $this->reportResource = $reportResource;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $ids = $this->filter->getCollection($this->collectionFactory->create())->getAllIds();
        $this->reportResource->deleteByIds($ids);
        $this->messageManager->addSuccessMessage(__('A total of %1 report(s) have been deleted.', count($ids)));

        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
