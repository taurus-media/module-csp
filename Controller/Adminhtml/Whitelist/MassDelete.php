<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Controller\Adminhtml\Whitelist;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Ui\Component\MassAction\Filter;
use Taurus\Csp\Model\ResourceModel\Whitelist\CollectionFactory;
use Taurus\Csp\Model\WhitelistManager;

class MassDelete extends Action implements HttpPostActionInterface
{
    const ADMIN_RESOURCE = 'Taurus_Csp::whitelist';

    /**
     * @var Filter
     */
    private Filter $filter;

    /**
     * @var CollectionFactory
     */
    private CollectionFactory $collectionFactory;

    /**
     * @var WhitelistManager
     */
    private WhitelistManager $whitelistManager;

    /**
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param WhitelistManager $whitelistManager
     */
    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory,
        WhitelistManager $whitelistManager
    ) {
        parent::__construct($context);
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
        $this->whitelistManager = $whitelistManager;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $ids = $this->filter->getCollection($this->collectionFactory->create())->getAllIds();
        $this->whitelistManager->delete($ids);
        $this->messageManager->addSuccessMessage(__('A total of %1 domain(s) have been removed from the whitelist. Flush the Full Page Cache to apply it.', count($ids)));

        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
