<?php

declare(strict_types=1);

namespace Cosmos\Framework\PageCache;

use Cosmos\Framework\Cache\CacheManager;
use Illuminate\Support\Facades\DB;

trait FlushesPageCache
{
    public static function bootFlushesPageCache(): void
    {
        $flush = function (self $model): void {
            $tags = $model->pageCacheTags();
            DB::connection($model->getConnectionName())->afterCommit(
                fn () => app(CacheManager::class)->flushTags(...$tags),
            );
        };

        static::saved($flush);
        static::deleted($flush);
    }

    /** @return list<string> */
    public function pageCacheTags(): array
    {
        return [$this->getTable(), $this->getTable().':'.$this->getKey()];
    }
}
