<?php
declare(strict_types=1);

namespace Ayasoftware\McpApi\Setup;

use Magento\Framework\Setup\InstallSchemaInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Integration\Api\AuthorizationServiceInterface;
use Magento\Integration\Api\IntegrationServiceInterface;

/**
 * Gives the "Ayasoftware Store Assistant" integration (etc/integration.xml) access to all
 * resources, like choosing Resource Access "All" in the admin.
 *
 * integration.xml cannot express "All": Magento only accepts resources below
 * Magento_Backend::admin there and silently drops Magento_Backend::all, which left the
 * integration with no permissions at all. Magento_Integration's own Recurring step creates
 * the integration on setup:upgrade; this one runs after it (module.xml sequence) and grants
 * the permissions the same way the admin form does.
 */
class Recurring implements InstallSchemaInterface
{
    public const INTEGRATION_NAME = 'Ayasoftware Store Assistant';

    public function __construct(
        private readonly IntegrationServiceInterface $integrationService,
        private readonly AuthorizationServiceInterface $authorizationService
    ) {
    }

    public function install(SchemaSetupInterface $setup, ModuleContextInterface $context)
    {
        $integration = $this->integrationService->findByName(self::INTEGRATION_NAME);
        if ($integration->getId()) {
            $this->authorizationService->grantAllPermissions((int)$integration->getId());
        }
    }
}
