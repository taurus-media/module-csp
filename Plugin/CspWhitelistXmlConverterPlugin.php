<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Plugin;

use Taurus\Csp\Helper\Data;
use Magento\Csp\Model\Collector\CspWhitelistXml\Converter;

class CspWhitelistXmlConverterPlugin
{
    /**
     * @var Data
     */
    private $helper;

    /**
     * @param Data $helper
     */
    public function __construct(
        Data $helper
    ) {
        $this->helper = $helper;
    }

    /**
     * Whitelist the configured domains, each only for its own CSP directive
     *
     * @param Converter $subject
     * @param array $config
     * @return array
     */
    public function afterConvert(Converter $subject, $config)
    {
        foreach ($this->helper->getTrustedDomains() as $directive => $domains) {
            $config[$directive]['hosts'] = array_merge($config[$directive]['hosts'] ?? [], $domains);
            $config[$directive]['hashes'] = $config[$directive]['hashes'] ?? [];
        }

        return $config;
    }
}
