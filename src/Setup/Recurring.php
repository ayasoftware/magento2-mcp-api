<?php
declare(strict_types=1);

namespace Ayasoftware\McpApi\Setup;

use Ayasoftware\McpApi\Model\StoreAssistantAccess;
use Magento\Framework\Setup\InstallSchemaInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;

/**
 * Grants the "Ayasoftware Store Assistant" integration (etc/integration.xml) its permissions.
 *
 * integration.xml cannot express "All": Magento only accepts resources below
 * Magento_Backend::admin there and silently drops Magento_Backend::all, which left the
 * integration with no permissions at all. Magento_Integration's own Recurring step creates (and
 * on changes, re-grants) the integration on setup:upgrade; this one runs after it (module.xml
 * sequence) and applies the Store Assistant Access setting: All by default, or the merchant's
 * Custom list, so an upgrade never undoes a merchant's choice.
 */
class Recurring implements InstallSchemaInterface
{
    /** @deprecated use StoreAssistantAccess::INTEGRATION_NAME */
    public const INTEGRATION_NAME = StoreAssistantAccess::INTEGRATION_NAME;

    public function __construct(private readonly StoreAssistantAccess $access)
    {
    }

    public function install(SchemaSetupInterface $setup, ModuleContextInterface $context)
    {
        $this->access->apply();
    }
}
