<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Whitelist extends AbstractDb
{
    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init('taurus_csp_whitelist', 'entity_id');
    }

    /**
     * Get all whitelisted domains
     *
     * @return array [id => ['directive' => ..., 'domain' => ...]]
     */
    public function getAllDomains(): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['entity_id', 'directive', 'domain'])
            ->order('entity_id');

        return $connection->fetchAssoc($select);
    }

    /**
     * Get the whitelisted domains of a CSP directive
     *
     * @param string $directive
     * @return string[]
     */
    public function getDomainsByDirective(string $directive): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['domain'])
            ->where('directive = ?', $directive);

        return $connection->fetchCol($select);
    }
}
