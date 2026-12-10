<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Controller\Adminhtml\Whitelist;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Taurus\Csp\Model\WhitelistManager;

class Delete extends Action implements HttpPostActionInterface
{
    const ADMIN_RESOURCE = 'Taurus_Csp::whitelist';

    /**
     * @var WhitelistManager
     */
    private WhitelistManager $whitelistManager;

    /**
     * @param Context $context
     * @param WhitelistManager $whitelistManager
     */
    public function __construct(Context $context, WhitelistManager $whitelistManager)
    {
        parent::__construct($context);
        $this->whitelistManager = $whitelistManager;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $ids = [(int)$this->getRequest()->getParam('id')];
        $this->whitelistManager->delete($ids);
        $this->messageManager->addSuccessMessage(__('The domain has been removed from the whitelist. Flush the Full Page Cache to apply it.'));

        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
