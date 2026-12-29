<?php
declare(strict_types=1);

namespace Ayasoftware\McpApi\Block\Adminhtml\System\Config;

use Ayasoftware\McpApi\Model\StoreAssistantAccess;
use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Integration\Helper\Data as IntegrationHelper;

/**
 * The same resource tree as Magento's role and integration forms (the mage rolesTree widget),
 * posting the ticked resources as this config field's value.
 */
class ResourceTree extends Field
{
    public function __construct(
        Context $context,
        private readonly StoreAssistantAccess $access,
        private readonly IntegrationHelper $integrationHelper,
        private readonly Json $json,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    protected function _getElementHtml(AbstractElement $element): string
    {
        // Never saved: start from everything ticked, so Custom begins where All was.
        $selected = $this->access->getSavedResources() ?? $this->access->getAllResourceIds();
        $tree = $this->integrationHelper->mapResources($this->access->getAdminResourceTree(), $selected);

        $fieldName = $element->getName() . '[]';
        $hidden = '';
        foreach ($selected as $id) {
            $hidden .= '<input type="hidden" name="' . $this->escapeHtmlAttr($fieldName) . '" value="'
                . $this->escapeHtmlAttr($id) . '"/>';
        }
        // Keeps the field in the post when nothing is ticked, so "no resources" can be saved.
        $hidden .= '<input type="hidden" name="' . $this->escapeHtmlAttr($element->getName() . '[__empty]')
            . '" value=""/>';

        $init = $this->json->serialize([
            'rolesTree' => [
                'treeInitData' => $tree,
                'editFormSelector' => '#config-edit-form',
                'resourceFieldName' => $fieldName,
            ],
        ]);

        return '<div id="' . $this->escapeHtmlAttr($element->getHtmlId()) . '" class="tree x-tree"'
            . ' data-role="resource-tree" data-mage-init=\'' . $this->escapeHtmlAttr($init) . '\'></div>'
            . $hidden;
    }

    protected function _isInheritCheckboxRequired(AbstractElement $element)
    {
        return false;
    }
}
