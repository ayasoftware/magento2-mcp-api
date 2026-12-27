<?php
/**
 * Copyright Ayasoftware
 */
declare(strict_types=1);

namespace Ayasoftware\McpApi\Review\Model\Data;

use Ayasoftware\McpApi\Review\Api\Data\ProductReviewsResultInterface;
use Magento\Framework\Api\AbstractSimpleObject;

/**
 * @inheritdoc
 */
class ProductReviewsResult extends AbstractSimpleObject implements ProductReviewsResultInterface
{
    /**
     * @inheritdoc
     */
    public function getItems()
    {
        return $this->_get(self::ITEMS);
    }

    /**
     * @inheritdoc
     */
    public function setItems(array $items)
    {
        return $this->setData(self::ITEMS, $items);
    }

    /**
     * @inheritdoc
     */
    public function getRequestedSku()
    {
        return $this->_get(self::REQUESTED_SKU);
    }

    /**
     * @inheritdoc
     */
    public function setRequestedSku($sku)
    {
        return $this->setData(self::REQUESTED_SKU, $sku);
    }

    /**
     * @inheritdoc
     */
    public function getResolvedSku()
    {
        return $this->_get(self::RESOLVED_SKU);
    }

    /**
     * @inheritdoc
     */
    public function setResolvedSku($sku)
    {
        return $this->setData(self::RESOLVED_SKU, $sku);
    }

    /**
     * @inheritdoc
     */
    public function getResolvedFromConfigurableChild()
    {
        return (bool) $this->_get(self::RESOLVED_FROM_CONFIGURABLE_CHILD);
    }

    /**
     * @inheritdoc
     */
    public function setResolvedFromConfigurableChild($resolved)
    {
        return $this->setData(self::RESOLVED_FROM_CONFIGURABLE_CHILD, (bool) $resolved);
    }

    /**
     * @inheritdoc
     */
    public function getMessage()
    {
        return $this->_get(self::MESSAGE);
    }

    /**
     * @inheritdoc
     */
    public function setMessage($message)
    {
        return $this->setData(self::MESSAGE, $message);
    }
}
