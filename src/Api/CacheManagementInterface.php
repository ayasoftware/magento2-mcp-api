<?php

declare(strict_types=1);

namespace Ayasoftware\McpApi\Api;

interface CacheManagementInterface
{
    /**
     * Flush every cache storage, the equivalent of bin/magento cache:flush.
     *
     * @return array<string, mixed>
     */
    public function flush(): array;

    /**
     * Clean specific cache types, the equivalent of bin/magento cache:clean <type>.
     *
     * @param string[] $types
     * @return array<string, mixed>
     */
    public function clean(array $types): array;

    /**
     * List the cache types this store knows about and whether each is enabled.
     *
     * @return array<string, mixed>
     */
    public function info(): array;
}
