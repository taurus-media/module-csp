<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Model\ResourceModel\Whitelist;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Taurus\Csp\Model\Whitelist;
use Taurus\Csp\Model\ResourceModel\Whitelist as WhitelistResource;

class Collection extends AbstractCollection
{
    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(Whitelist::class, WhitelistResource::class);
    }
}
