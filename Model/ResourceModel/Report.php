<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Report extends AbstractDb
{
    /**
     * Max number of stored reports, so the public endpoint can't flood the table
     */
    private const MAX_ROWS = 1000;

    /**
     * Max length of the URL columns
     */
    private const MAX_URL_LENGTH = 1024;

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init('taurus_csp_report', 'entity_id');
    }

    /**
     * Save a violation, or increase the hits if the origin is already reported for the directive
     *
     * @param string $directive
     * @param string $blockedOrigin
     * @param string $blockedUrl
     * @param string $documentUrl
     * @return void
     */
    public function saveViolation(string $directive, string $blockedOrigin, string $blockedUrl, string $documentUrl): void
    {
        $connection = $this->getConnection();
        $table = $this->getMainTable();

        $exists = $connection->fetchOne(
            $connection->select()
                ->from($table, ['entity_id'])
                ->where('directive = ?', $directive)
                ->where('blocked_origin = ?', $blockedOrigin)
        );
        if (!$exists && $connection->fetchOne($connection->select()->from($table, ['COUNT(*)'])) >= self::MAX_ROWS) {
            return;
        }

        $connection->insertOnDuplicate(
            $table,
            [
                'directive' => $directive,
                'blocked_origin' => $blockedOrigin,
                'blocked_url' => mb_substr($blockedUrl, 0, self::MAX_URL_LENGTH),
                'document_url' => mb_substr($documentUrl, 0, self::MAX_URL_LENGTH),
            ],
            ['blocked_url', 'document_url', 'hits' => new \Zend_Db_Expr('hits + 1')]
        );
    }

    /**
     * Get the reported origins of a CSP directive
     *
     * @param string $directive
     * @return array [id => origin]
     */
    public function getOriginsByDirective(string $directive): array
    {
        $connection = $this->getConnection();
        $select = $connection->select()
            ->from($this->getMainTable(), ['entity_id', 'blocked_origin'])
            ->where('directive = ?', $directive);

        return $connection->fetchPairs($select);
    }

    /**
     * Delete reports by IDs
     *
     * @param int[] $ids
     * @return void
     */
    public function deleteByIds(array $ids): void
    {
        if ($ids) {
            $this->getConnection()->delete($this->getMainTable(), ['entity_id IN (?)' => $ids]);
        }
    }
}
