<?php
/**
 * Copyright Ayasoftware
 */
declare(strict_types=1);

namespace Ayasoftware\McpApi\Review\Api;

/**
 * Retrieve product reviews by sku
 *
 * Used fully qualified namespaces in annotations for proper work of WebApi request parser
 *
 * @api
 */
interface GetProductReviewsInterface
{
    /**
     * Get product reviews.
     *
     * If $sku is a simple product used as a variation (child) of a
     * configurable product, and it has no reviews of its own, the reviews
     * of its configurable parent are returned instead — Magento always
     * attaches reviews to the parent, never to individual variations. See
     * the result's resolved_from_configurable_child flag and message.
     *
     * @param string $sku
     * @return \Ayasoftware\McpApi\Review\Api\Data\ProductReviewsResultInterface
     */
    public function execute(string $sku);
}
