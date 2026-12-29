<?php

declare(strict_types=1);

namespace Cosmos\Framework\Cache;

use Illuminate\Cache\DatabaseStore;
use Illuminate\Cache\FileStore;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Config\Repository as Config;

/**
 * The database and file stores delete an expired entry only when its key is read again.
 */
final readonly class CachePruner
{
    public function __construct(
        private Factory $stores,
        private CacheManager $cache,
        private Config $config,
    ) {}

    /** @return ?int number of deleted entries; null when the store expires them on its own */
    public function prune(): ?int
    {
        $store = $this->stores->store()->getStore();

        return match (true) {
            $store instanceof DatabaseStore => $this->pruneDatabase($store),
            $store instanceof FileStore => $this->pruneFiles($store),
            default => null,
        };
    }

    private function pruneDatabase(DatabaseStore $store): int
    {
        $name = (string) $this->config->get('cache.default');
        $table = fn () => $store->getConnection()->table((string) $this->config->get("cache.stores.{$name}.table", 'cache'));
        $deleted = $table()->where('expiration', '<', time())->delete();

        foreach (array_keys($this->cache->types()) as $type) {
            $all = $store->getPrefix()."cosmos:{$type}:";
            $deleted += $table()
                ->where('key', 'like', $all.'%')
                ->where('key', 'not like', $store->getPrefix().$this->cache->keyPrefix($type).'%')
                ->where('key', '!=', $all.'generation')
                ->delete();
        }

        return $deleted;
    }

    private function pruneFiles(FileStore $store): int
    {
        $files = $store->getFilesystem();
        $directory = $store->getDirectory();
        if (! $files->isDirectory($directory)) {
            return 0;
        }

        $deleted = 0;
        foreach ($files->allFiles($directory) as $file) {
            if (preg_match('~^[0-9a-f]{2}/[0-9a-f]{2}/[0-9a-f]{40}$~', str_replace('\\', '/', $file->getRelativePathname())) !== 1) {
                continue;
            }
            $expiration = (string) @file_get_contents($file->getPathname(), length: 10);
            if (strlen($expiration) === 10 && (int) $expiration < time() && $files->delete($file->getPathname())) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
