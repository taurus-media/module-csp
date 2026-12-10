<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Model;

use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\Exception\AlreadyExistsException;
use Magento\Framework\Exception\LocalizedException;
use Magento\PageCache\Model\Cache\Type as FullPageCache;
use Taurus\Csp\Helper\Data;
use Taurus\Csp\Model\ResourceModel\Report as ReportResource;
use Taurus\Csp\Model\ResourceModel\Whitelist as WhitelistResource;

class WhitelistManager
{
    /**
     * Optional scheme, optional wildcard, host and optional port
     */
    private const DOMAIN_PATTERN = '#^((https?|wss?)://)?(\*\.)?([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)*[a-z0-9]([a-z0-9-]*[a-z0-9])?(:\d{1,5})?$#';

    /**
     * @var WhitelistFactory
     */
    private WhitelistFactory $whitelistFactory;

    /**
     * @var WhitelistResource
     */
    private WhitelistResource $whitelistResource;

    /**
     * @var ReportResource
     */
    private ReportResource $reportResource;

    /**
     * @var DomainMatcher
     */
    private DomainMatcher $domainMatcher;

    /**
     * @var TypeListInterface
     */
    private TypeListInterface $cacheTypeList;

    /**
     * @param WhitelistFactory $whitelistFactory
     * @param WhitelistResource $whitelistResource
     * @param ReportResource $reportResource
     * @param DomainMatcher $domainMatcher
     * @param TypeListInterface $cacheTypeList
     */
    public function __construct(
        WhitelistFactory $whitelistFactory,
        WhitelistResource $whitelistResource,
        ReportResource $reportResource,
        DomainMatcher $domainMatcher,
        TypeListInterface $cacheTypeList
    ) {
        $this->whitelistFactory = $whitelistFactory;
        $this->whitelistResource = $whitelistResource;
        $this->reportResource = $reportResource;
        $this->domainMatcher = $domainMatcher;
        $this->cacheTypeList = $cacheTypeList;
    }

    /**
     * Whitelist a domain for a CSP directive and remove the reports it covers
     *
     * @param string $directive
     * @param string $domain
     * @return string the saved domain
     * @throws LocalizedException
     */
    public function add(string $directive, string $domain): string
    {
        $domain = strtolower(trim($domain));
        if (!in_array($directive, Data::DIRECTIVES, true)) {
            throw new LocalizedException(__('"%1" is not a supported CSP directive.', $directive));
        }
        if (!preg_match(self::DOMAIN_PATTERN, $domain)) {
            throw new LocalizedException(
                __('"%1" is not a valid domain. Examples: https://www.google.com, *.google.com', $domain)
            );
        }

        try {
            $whitelist = $this->whitelistFactory->create()->setData(['directive' => $directive, 'domain' => $domain]);
            $this->whitelistResource->save($whitelist);
        } catch (AlreadyExistsException $e) {
            throw new LocalizedException(__('"%1" is already whitelisted for %2.', $domain, $directive));
        }

        $coveredReportIds = [];
        foreach ($this->reportResource->getOriginsByDirective($directive) as $id => $origin) {
            if ($this->domainMatcher->matches($origin, $domain)) {
                $coveredReportIds[] = $id;
            }
        }
        $this->reportResource->deleteByIds($coveredReportIds);

        $this->invalidateFullPageCache();

        return $domain;
    }

    /**
     * Remove domains from the whitelist
     *
     * @param int[] $ids
     * @return void
     */
    public function delete(array $ids): void
    {
        if (!$ids) {
            return;
        }

        $this->whitelistResource->getConnection()->delete(
            $this->whitelistResource->getMainTable(),
            ['entity_id IN (?)' => $ids]
        );
        $this->invalidateFullPageCache();
    }

    /**
     * The full page cache stores the CSP header with each page
     *
     * @return void
     */
    private function invalidateFullPageCache(): void
    {
        $this->cacheTypeList->invalidate(FullPageCache::TYPE_IDENTIFIER);
    }
}
