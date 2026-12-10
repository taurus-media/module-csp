<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Taurus\Csp\Model\ResourceModel\Whitelist as WhitelistResource;

class Data extends AbstractHelper
{
    /**
     * CSP directives that can have whitelisted domains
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
     * @var WhitelistResource
     */
    private WhitelistResource $whitelistResource;

    /**
     * @param Context $context
     * @param WhitelistResource $whitelistResource
     */
    public function __construct(Context $context, WhitelistResource $whitelistResource)
    {
        parent::__construct($context);
        $this->whitelistResource = $whitelistResource;
    }

    /**
     * Get whitelisted domains per CSP directive (System > Tools > CSP Whitelist)
     *
     * @return array [directive => [id => domain]]
     */
    public function getTrustedDomains(): array
    {
        $result = [];
        foreach ($this->whitelistResource->getAllDomains() as $id => $row) {
            $result[$row['directive']]['taurus_' . $id] = $row['domain'];
        }

        return $result;
    }
}
