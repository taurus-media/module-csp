<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Remove the values saved with the "Policies" admin settings removed in 2.0.0,
 * so checkout and admin order create use the core CSP policies again
 */
class RemoveCspPolicyOverrides implements DataPatchInterface
{
    private const PATHS = [
        'csp/policies/storefront_checkout_index_index/scripts/inline',
        'csp/policies/storefront_checkout_index_index/scripts/event_handlers',
        'csp/policies/admin_sales_order_create_index/scripts/inline',
        'csp/policies/admin_sales_order_create_index/scripts/event_handlers',
    ];

    /**
     * @var ModuleDataSetupInterface
     */
    private ModuleDataSetupInterface $moduleDataSetup;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(ModuleDataSetupInterface $moduleDataSetup)
    {
        $this->moduleDataSetup = $moduleDataSetup;
    }

    /**
     * @inheritdoc
     */
    public function apply()
    {
        $this->moduleDataSetup->getConnection()->delete(
            $this->moduleDataSetup->getTable('core_config_data'),
            ['path IN (?)' => self::PATHS]
        );

        return $this;
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases()
    {
        return [];
    }
}
