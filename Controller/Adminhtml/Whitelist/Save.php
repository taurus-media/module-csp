<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Controller\Adminhtml\Whitelist;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Taurus\Csp\Model\WhitelistManager;

class Save extends Action implements HttpPostActionInterface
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
        $directive = (string)$this->getRequest()->getParam('directive');
        $domain = (string)$this->getRequest()->getParam('domain');

        try {
            $domain = $this->whitelistManager->add($directive, $domain);
            $this->messageManager->addSuccessMessage(
                __('"%1" has been whitelisted for %2. Flush the Full Page Cache to apply it.', $domain, $directive)
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            return $this->resultRedirectFactory->create()->setPath('*/*/new');
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
