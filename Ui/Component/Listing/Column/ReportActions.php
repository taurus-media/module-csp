<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Ui\Component\Listing\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Taurus\Csp\Model\DomainMatcher;

class ReportActions extends Column
{
    /**
     * @var UrlInterface
     */
    private UrlInterface $urlBuilder;

    /**
     * @var DomainMatcher
     */
    private DomainMatcher $domainMatcher;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param UrlInterface $urlBuilder
     * @param DomainMatcher $domainMatcher
     * @param array $components
     * @param array $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        DomainMatcher $domainMatcher,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
        $this->urlBuilder = $urlBuilder;
        $this->domainMatcher = $domainMatcher;
    }

    /**
     * @inheritdoc
     */
    public function prepareDataSource(array $dataSource)
    {
        if (!isset($dataSource['data']['items'])) {
            return $dataSource;
        }

        $name = $this->getData('name');
        foreach ($dataSource['data']['items'] as &$item) {
            $id = $item['entity_id'];
            $origin = $item['blocked_origin'];

            // The actions need a confirm, otherwise they are opened as GET links even with 'post'
            $item[$name]['allow'] = [
                'href' => $this->urlBuilder->getUrl('taurus_csp/report/allow', ['id' => $id]),
                'label' => __('Allow %1', $origin),
                'post' => true,
                'confirm' => [
                    'title' => __('Allow %1', $origin),
                    'message' => __('Add %1 to the %2 whitelist?', $origin, $item['directive']),
                ],
            ];

            $wildcard = $this->domainMatcher->getWildcard((string)parse_url($origin, PHP_URL_HOST));
            if ($wildcard) {
                $item[$name]['allow_wildcard'] = [
                    'href' => $this->urlBuilder->getUrl('taurus_csp/report/allow', ['id' => $id, 'wildcard' => 1]),
                    'label' => __('Allow %1', $wildcard),
                    'post' => true,
                    'confirm' => [
                        'title' => __('Allow %1', $wildcard),
                        'message' => __('Add %1 to the %2 whitelist?', $wildcard, $item['directive']),
                    ],
                ];
            }

            $item[$name]['delete'] = [
                'href' => $this->urlBuilder->getUrl('taurus_csp/report/delete', ['id' => $id]),
                'label' => __('Delete'),
                'post' => true,
                'confirm' => [
                    'title' => __('Delete report'),
                    'message' => __('Delete the report of %1?', $origin),
                ],
            ];
        }

        return $dataSource;
    }
}
