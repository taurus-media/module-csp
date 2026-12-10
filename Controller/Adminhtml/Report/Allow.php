<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Controller\Adminhtml\Report;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Taurus\Csp\Model\DomainMatcher;
use Taurus\Csp\Model\ReportFactory;
use Taurus\Csp\Model\ResourceModel\Report as ReportResource;
use Taurus\Csp\Model\WhitelistManager;

/**
 * Whitelist the blocked origin of a report (or its wildcard) for the report's directive
 */
class Allow extends Action implements HttpPostActionInterface
{
    const ADMIN_RESOURCE = 'Taurus_Csp::reports';

    /**
     * @var ReportFactory
     */
    private ReportFactory $reportFactory;

    /**
     * @var ReportResource
     */
    private ReportResource $reportResource;

    /**
     * @var DomainMatcher
     */
    private DomainMatcher $domainMatcher;

    /**
     * @var WhitelistManager
     */
    private WhitelistManager $whitelistManager;

    /**
     * @param Context $context
     * @param ReportFactory $reportFactory
     * @param ReportResource $reportResource
     * @param DomainMatcher $domainMatcher
     * @param WhitelistManager $whitelistManager
     */
    public function __construct(
        Context $context,
        ReportFactory $reportFactory,
        ReportResource $reportResource,
        DomainMatcher $domainMatcher,
        WhitelistManager $whitelistManager
    ) {
        parent::__construct($context);
        $this->reportFactory = $reportFactory;
        $this->reportResource = $reportResource;
        $this->domainMatcher = $domainMatcher;
        $this->whitelistManager = $whitelistManager;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $report = $this->reportFactory->create();
        $this->reportResource->load($report, (int)$this->getRequest()->getParam('id'));

        try {
            if (!$report->getId()) {
                throw new LocalizedException(__('The report no longer exists.'));
            }

            $domain = $report->getBlockedOrigin();
            if ($this->getRequest()->getParam('wildcard')) {
                $domain = $this->domainMatcher->getWildcard((string)parse_url($domain, PHP_URL_HOST)) ?? $domain;
            }

            $domain = $this->whitelistManager->add($report->getDirective(), $domain);
            $this->messageManager->addSuccessMessage(
                __('"%1" has been whitelisted for %2. Flush the Full Page Cache to apply it.', $domain, $report->getDirective())
            );
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
        }

        return $this->resultRedirectFactory->create()->setPath('*/*/index');
    }
}
