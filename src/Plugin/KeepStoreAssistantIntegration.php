<?php
declare(strict_types=1);

namespace Ayasoftware\McpApi\Plugin;

use Ayasoftware\McpApi\Model\StoreAssistantAccess;
use Magento\Integration\Api\IntegrationServiceInterface;
use Magento\Integration\Model\ConfigBasedIntegrationManager;
use Magento\Integration\Model\Config\Converter;
use Magento\Integration\Model\Integration;

/**
 * Stops setup:upgrade from deleting and recreating the "Ayasoftware Store Assistant" integration.
 *
 * On every setup:upgrade Magento compares a config-file integration's granted resources with
 * the ones listed in integration.xml and, if they differ, deletes the integration and creates
 * it again with status "Reset" (new consumer, no tokens). This integration's resources are never
 * the ones in integration.xml: "All" cannot be listed there, and the merchant may choose Custom.
 * So without this plugin every setup:upgrade (for any extension) disconnected the store and the
 * merchant had to click Reauthorize and connect again.
 *
 * Here an existing integration is updated in place (email and URLs from integration.xml) and
 * left out of Magento's processing; Setup/Recurring.php then applies the Store Assistant Access
 * setting. A missing integration is still created by Magento as usual.
 */
class KeepStoreAssistantIntegration
{
    public function __construct(private readonly IntegrationServiceInterface $integrationService)
    {
    }

    public function beforeProcessConfigBasedIntegrations(
        ConfigBasedIntegrationManager $subject,
        array $integrations
    ): array {
        $name = StoreAssistantAccess::INTEGRATION_NAME;
        if (!isset($integrations[$name])) {
            return [$integrations];
        }
        $integration = $this->integrationService->findByName($name);
        if (!$integration->getId()) {
            return [$integrations];
        }

        $details = $integrations[$name];
        $wanted = array_filter([
            Integration::EMAIL => $details[Converter::KEY_EMAIL] ?? null,
            Integration::ENDPOINT => $details[Converter::KEY_AUTHENTICATION_ENDPOINT_URL] ?? null,
            Integration::IDENTITY_LINK_URL => $details[Converter::KEY_IDENTITY_LINKING_URL] ?? null,
        ], static fn ($v) => $v !== null);
        $changed = false;
        foreach ($wanted as $key => $value) {
            if ((string)$integration->getData($key) !== (string)$value) {
                $changed = true;
            }
        }
        if ($changed) {
            $this->integrationService->update($wanted + [
                Integration::ID => $integration->getId(),
                Integration::NAME => $name,
                Integration::SETUP_TYPE => Integration::TYPE_CONFIG,
            ]);
        }

        unset($integrations[$name]);
        return [$integrations];
    }
}
