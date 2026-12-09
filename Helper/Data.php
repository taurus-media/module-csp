<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Helper;

use Magento\Framework\App\Helper\AbstractHelper;

class Data extends AbstractHelper
{
    const XML_PATH_WHITELIST = 'csp/whitelist/';

    /**
     * CSP directives that have their own whitelist field in the admin config
     */
    const DIRECTIVES = [
        'script-src',
        'style-src',
        'img-src',
        'connect-src',
        'media-src',
        'font-src',
        'frame-src',
        'form-action',
    ];

    /**
     * Get whitelisted domains per CSP directive from admin config
     *
     * @return array [directive => [id => domain]]
     */
    public function getTrustedDomains(): array
    {
        $result = [];
        foreach (self::DIRECTIVES as $directive) {
            $configPath = self::XML_PATH_WHITELIST . str_replace('-', '_', $directive);
            $domains = explode("\n", (string)$this->scopeConfig->getValue($configPath));
            foreach ($domains as $i => $domain) {
                $domain = trim($domain);
                if ($domain !== '') {
                    $result[$directive]['custom_config_' . $i] = $domain;
                }
            }
        }

        return $result;
    }
}
