<?php
/**
 * Copyright (c) 2024. Taurus. All rights reserved
 * @author Alex Tolochko
 */

namespace Taurus\Csp\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Taurus\Csp\Helper\Data;

class Directive implements OptionSourceInterface
{
    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        $options = [];
        foreach (Data::DIRECTIVES as $directive) {
            $options[] = ['value' => $directive, 'label' => $directive];
        }

        return $options;
    }
}
