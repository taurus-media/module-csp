<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Controller\Report;

use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\CsrfAwareActionInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\Request\InvalidRequestException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;
use Taurus\Csp\Model\ReportProcessor;

/**
 * Endpoint for the CSP violation reports sent by browsers (Report URI)
 */
class Index implements HttpPostActionInterface, CsrfAwareActionInterface
{
    /**
     * @var HttpRequest
     */
    private HttpRequest $request;

    /**
     * @var ResultFactory
     */
    private ResultFactory $resultFactory;

    /**
     * @var ReportProcessor
     */
    private ReportProcessor $reportProcessor;

    /**
     * @var LoggerInterface
     */
    private LoggerInterface $logger;

    /**
     * @param HttpRequest $request
     * @param ResultFactory $resultFactory
     * @param ReportProcessor $reportProcessor
     * @param LoggerInterface $logger
     */
    public function __construct(
        HttpRequest $request,
        ResultFactory $resultFactory,
        ReportProcessor $reportProcessor,
        LoggerInterface $logger
    ) {
        $this->request = $request;
        $this->resultFactory = $resultFactory;
        $this->reportProcessor = $reportProcessor;
        $this->logger = $logger;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        try {
            $this->reportProcessor->process((string)$this->request->getContent());
        } catch (\Exception $e) {
            $this->logger->error('CSP report processing failed: ' . $e->getMessage());
        }

        /** @var Raw $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        $result->setHttpResponseCode(204);
        $result->setContents('');

        return $result;
    }

    /**
     * Browsers send the reports without a form key
     *
     * @inheritdoc
     */
    public function createCsrfValidationException(RequestInterface $request): ?InvalidRequestException
    {
        return null;
    }

    /**
     * @inheritdoc
     */
    public function validateForCsrf(RequestInterface $request): ?bool
    {
        return true;
    }
}
