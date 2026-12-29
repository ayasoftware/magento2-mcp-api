<?php
declare(strict_types=1);

namespace Ayasoftware\McpApi\Observer;

use Ayasoftware\McpApi\Model\StoreAssistantAccess;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/** Saving the "Store Assistant Access" setting updates the integration's permissions at once. */
class ApplyStoreAssistantAccess implements ObserverInterface
{
    public function __construct(private readonly StoreAssistantAccess $access)
    {
    }

    public function execute(Observer $observer): void
    {
        $this->access->apply();
    }
}
