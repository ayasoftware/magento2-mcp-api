<?php
declare(strict_types=1);

namespace Ayasoftware\McpApi\Model\Config\Source;

use Ayasoftware\McpApi\Model\StoreAssistantAccess;
use Magento\Framework\Data\OptionSourceInterface;

class Access implements OptionSourceInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => StoreAssistantAccess::ACCESS_ALL, 'label' => __('All')],
            ['value' => StoreAssistantAccess::ACCESS_CUSTOM, 'label' => __('Custom')],
        ];
    }
}
