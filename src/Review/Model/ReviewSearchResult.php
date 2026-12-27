<?php
/**
 * Copyright Ayasoftware
 */
namespace Ayasoftware\McpApi\Review\Model;

use Ayasoftware\McpApi\Review\Api\Data\ReviewSearchResultInterface;
use Magento\Framework\Api\SearchResults;

/**
 * @inheritdoc
 */
class ReviewSearchResult extends SearchResults implements ReviewSearchResultInterface
{
}
