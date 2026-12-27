<?php
/**
 * Copyright Ayasoftware
 */
declare(strict_types=1);

namespace Ayasoftware\McpApi\Review\Api\Data;

/**
 * Result of GetProductReviewsInterface::execute
 *
 * Reviews in Magento are always attached to the product entity a shopper
 * actually reviewed. For a configurable product's variations (its simple
 * child SKUs), that is always the parent configurable product, never the
 * child — Magento never records a review against a child SKU directly.
 * When the requested SKU is such a child, this result carries the
 * reviews of its configurable parent instead, and flags that fallback so
 * callers can explain it rather than mistake it for "no reviews."
 *
 * Used fully qualified namespaces in annotations for proper work of WebApi request parser
 *
 * @api
 */
interface ProductReviewsResultInterface
{
    const ITEMS = 'items';
    const REQUESTED_SKU = 'requested_sku';
    const RESOLVED_SKU = 'resolved_sku';
    const RESOLVED_FROM_CONFIGURABLE_CHILD = 'resolved_from_configurable_child';
    const MESSAGE = 'message';

    /**
     * The reviews, always for resolved_sku (the requested SKU unless it was a configurable child).
     *
     * @return \Ayasoftware\McpApi\Review\Api\Data\ReviewInterface[]
     */
    public function getItems();

    /**
     * @param \Ayasoftware\McpApi\Review\Api\Data\ReviewInterface[] $items
     * @return $this
     */
    public function setItems(array $items);

    /**
     * The SKU that was originally requested.
     *
     * @return string
     */
    public function getRequestedSku();

    /**
     * @param string $sku
     * @return $this
     */
    public function setRequestedSku($sku);

    /**
     * The SKU the reviews actually belong to — equal to requested_sku unless
     * resolved_from_configurable_child is true, in which case this is the
     * configurable parent's SKU.
     *
     * @return string
     */
    public function getResolvedSku();

    /**
     * @param string $sku
     * @return $this
     */
    public function setResolvedSku($sku);

    /**
     * True if requested_sku is a configurable product's simple child and the
     * reviews shown were resolved from its configurable parent instead.
     *
     * @return bool
     */
    public function getResolvedFromConfigurableChild();

    /**
     * @param bool $resolved
     * @return $this
     */
    public function setResolvedFromConfigurableChild($resolved);

    /**
     * Human-readable explanation of the fallback, set only when
     * resolved_from_configurable_child is true.
     *
     * @return string|null
     */
    public function getMessage();

    /**
     * @param string|null $message
     * @return $this
     */
    public function setMessage($message);
}
