<?php

declare(strict_types=1);

namespace Ayasoftware\McpApi\Model;

use Ayasoftware\McpApi\Api\CacheManagementInterface;
use Magento\Framework\App\Cache\Frontend\Pool;
use Magento\Framework\App\Cache\TypeListInterface;

/**
 * Magento exposes no REST route for cache management, so the MCP server had
 * nothing to call. This adds the two operations the assistant needs: flush
 * everything, or clean named types.
 */
class CacheManagement implements CacheManagementInterface
{
    public function __construct(
        private readonly TypeListInterface $cacheTypeList,
        private readonly Pool $cacheFrontendPool
    ) {
    }

    public function flush(): array
    {
        $startedAt = microtime(true);
        $startedAtIso = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));

        try {
            foreach ($this->cacheFrontendPool as $cacheFrontend) {
                $cacheFrontend->getBackend()->clean();
            }
        } catch (\Throwable $exception) {
            return [
                'success' => false,
                'action' => 'flush',
                'started_at' => $startedAtIso->format(DATE_ATOM),
                'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
                'message' => $exception->getMessage(),
            ];
        }

        return [
            'success' => true,
            'action' => 'flush',
            'started_at' => $startedAtIso->format(DATE_ATOM),
            'finished_at' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(DATE_ATOM),
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'message' => 'All cache storages were flushed.',
        ];
    }

    public function clean(array $types): array
    {
        $startedAt = microtime(true);
        $startedAtIso = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $available = $this->getCacheTypes();
        $availableIds = array_column($available, 'id');

        $requested = [];
        foreach ($types as $type) {
            $type = trim((string) $type);
            if ($type !== '') {
                $requested[] = $type;
            }
        }

        if ($requested === []) {
            return [
                'success' => false,
                'action' => 'clean',
                'message' => 'No cache types were given. Pass one or more of: ' . implode(', ', $availableIds),
                'available_types' => $availableIds,
            ];
        }

        $unknown = array_values(array_diff($requested, $availableIds));
        if ($unknown !== []) {
            return [
                'success' => false,
                'action' => 'clean',
                'message' => 'Unknown cache type(s): ' . implode(', ', $unknown),
                'available_types' => $availableIds,
            ];
        }

        $results = [];
        foreach ($requested as $type) {
            try {
                $this->cacheTypeList->cleanType($type);
                $results[] = ['type' => $type, 'success' => true];
            } catch (\Throwable $exception) {
                $results[] = ['type' => $type, 'success' => false, 'message' => $exception->getMessage()];
            }
        }

        return [
            'success' => !in_array(false, array_column($results, 'success'), true),
            'action' => 'clean',
            'started_at' => $startedAtIso->format(DATE_ATOM),
            'finished_at' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(DATE_ATOM),
            'duration_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'results' => $results,
        ];
    }

    public function info(): array
    {
        return [
            'generated_at' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format(DATE_ATOM),
            'types' => $this->getCacheTypes(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getCacheTypes(): array
    {
        $types = [];

        foreach ($this->cacheTypeList->getTypes() as $type) {
            $types[] = [
                'id' => (string) $type->getId(),
                'label' => (string) $type->getCacheType(),
                'description' => (string) $type->getDescription(),
                'status' => (int) $type->getStatus() === 1,
            ];
        }

        return $types;
    }
}
