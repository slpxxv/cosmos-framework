<?php

declare(strict_types=1);

namespace Cosmos\Framework\PageCache;

use Cosmos\Framework\Cache\CacheManager;

final class PageTags
{
    /** @var array<string, string> */
    private array $tags = [];

    public function __construct(private readonly CacheManager $cache) {}

    public function add(string ...$tags): void
    {
        foreach ($tags as $tag) {
            $this->tags[$tag] ??= $this->cache->tagVersion($tag);
        }
    }

    /** @return array<string, string> */
    public function all(): array
    {
        return $this->tags;
    }

    public function reset(): void
    {
        $this->tags = [];
    }
}
