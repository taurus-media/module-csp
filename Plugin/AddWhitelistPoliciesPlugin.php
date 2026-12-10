<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Plugin;

use Magento\Csp\Model\Collector\CspWhitelistXmlCollector;
use Magento\Csp\Model\Policy\FetchPolicy;
use Taurus\Csp\Helper\Data;

/**
 * Adds the domains of System > Tools > CSP Whitelist, each only to its own CSP directive.
 * The policies are merged with the existing ones of the same directive by \Magento\Csp\Model\CompositePolicyCollector.
 * Not cached in the config cache, so a whitelist change only requires a full page cache flush
 */
class AddWhitelistPoliciesPlugin
{
    /**
     * @var Data
     */
    private Data $helper;

    /**
     * @param Data $helper
     */
    public function __construct(Data $helper)
    {
        $this->helper = $helper;
    }

    /**
     * @param CspWhitelistXmlCollector $subject
     * @param array $policies
     * @return array
     */
    public function afterCollect(CspWhitelistXmlCollector $subject, array $policies): array
    {
        foreach ($this->helper->getTrustedDomains() as $directive => $domains) {
            $policies[] = new FetchPolicy($directive, false, array_values($domains));
        }

        return $policies;
    }
}
