<?php
declare(strict_types=1);

namespace Ayasoftware\McpApi\Review\Api;

interface ReviewAggregatorInterface
{
    public function aggregate(\Ayasoftware\McpApi\Review\Api\Data\ReviewInterface $review): void;
}
