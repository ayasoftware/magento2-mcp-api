<?php
declare(strict_types=1);

namespace Ayasoftware\McpApi\Model;

use Magento\Framework\Acl\AclResource\ProviderInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Integration\Api\AuthorizationServiceInterface;
use Magento\Integration\Api\IntegrationServiceInterface;

/**
 * Applies the "Store Assistant Access" setting (Stores > Configuration > Ayasoftware >
 * Store Assistant (MCP API)) to the "Ayasoftware Store Assistant" integration.
 *
 * Magento does not let the admin edit integrations created from etc/integration.xml, and
 * integration.xml cannot express "All" (Magento drops Magento_Backend::all there), so the
 * permissions are granted from here: on setup:upgrade (Setup/Recurring.php) and whenever the
 * setting is saved. "All" is the default, so stores that never touch the setting keep full access.
 */
class StoreAssistantAccess
{
    public const INTEGRATION_NAME = 'Ayasoftware Store Assistant';
    public const XML_PATH_ACCESS = 'ayasoftware_mcpapi/store_assistant/access';
    public const XML_PATH_RESOURCES = 'ayasoftware_mcpapi/store_assistant/resources';
    public const ACCESS_ALL = 'all';
    public const ACCESS_CUSTOM = 'custom';

    public function __construct(
        private readonly IntegrationServiceInterface $integrationService,
        private readonly AuthorizationServiceInterface $authorizationService,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly ProviderInterface $aclResourceProvider
    ) {
    }

    public function isCustom(): bool
    {
        return $this->scopeConfig->getValue(self::XML_PATH_ACCESS) === self::ACCESS_CUSTOM;
    }

    /**
     * Resource ids saved for Custom access, or null when the list has never been saved.
     *
     * @return string[]|null
     */
    public function getSavedResources(): ?array
    {
        $value = $this->scopeConfig->getValue(self::XML_PATH_RESOURCES);
        if ($value === null) {
            return null;
        }
        return array_values(array_filter(array_map('trim', explode(',', (string)$value)), 'strlen'));
    }

    /**
     * Every ACL resource id below Magento_Backend::admin, in tree order.
     *
     * @return string[]
     */
    public function getAllResourceIds(): array
    {
        $ids = [];
        $walk = function (array $nodes) use (&$walk, &$ids): void {
            foreach ($nodes as $node) {
                if (isset($node['id'])) {
                    $ids[] = (string)$node['id'];
                }
                if (!empty($node['children'])) {
                    $walk($node['children']);
                }
            }
        };
        $walk($this->getAdminResourceTree());
        return $ids;
    }

    /**
     * The ACL tree below Magento_Backend::admin, as the admin role and integration forms show it.
     */
    public function getAdminResourceTree(): array
    {
        foreach ($this->aclResourceProvider->getAclResources() as $node) {
            if (($node['id'] ?? null) === 'Magento_Backend::admin') {
                return $node['children'] ?? [];
            }
        }
        return [];
    }

    /**
     * Grants the integration what the setting says. Returns false when the integration does not
     * exist (yet), for example before setup:upgrade has created it.
     */
    public function apply(): bool
    {
        $integration = $this->integrationService->findByName(self::INTEGRATION_NAME);
        if (!$integration->getId()) {
            return false;
        }
        $integrationId = (int)$integration->getId();

        if (!$this->isCustom()) {
            $this->authorizationService->grantAllPermissions($integrationId);
            return true;
        }

        $saved = $this->getSavedResources();
        if ($saved === null) {
            // Custom chosen but no list saved yet: keep everything rather than lock the store out.
            $this->authorizationService->grantAllPermissions($integrationId);
            return true;
        }
        $known = array_flip($this->getAllResourceIds());
        $resources = array_values(array_filter($saved, static fn ($id) => isset($known[$id])));
        $this->authorizationService->grantPermissions($integrationId, $resources);
        return true;
    }
}
