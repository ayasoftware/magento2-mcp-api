<?php
declare(strict_types=1);

namespace Ayasoftware\McpApi\Model\Config\Backend;

use Magento\Framework\App\Config\Value;

/**
 * The resource tree posts one value per ticked item (plus an empty marker so that unticking
 * everything is saved too); they are stored as one comma-separated list of ACL resource ids.
 */
class Resources extends Value
{
    public function beforeSave()
    {
        $value = $this->getValue();
        $items = is_array($value) ? $value : explode(',', (string)$value);
        $clean = [];
        foreach ($items as $item) {
            $item = trim((string)$item);
            // ACL ids look like Vendor_Module::name.
            if ($item !== '' && preg_match('/^[A-Za-z0-9_]+::[A-Za-z0-9_.\-]+$/', $item)) {
                $clean[$item] = true;
            }
        }
        $this->setValue(implode(',', array_keys($clean)));
        return parent::beforeSave();
    }
}
