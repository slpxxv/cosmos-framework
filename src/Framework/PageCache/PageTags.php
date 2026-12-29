<?php

declare(strict_types=1);

namespace Cosmos\Framework\PageCache;

use Cosmos\Framework\Cache\CacheManager;

final class PageTags
{
    /** @var array<string, string> */
    private array $tags = [];

    /** @var array<string, string> */
    private array $known = [];

    public function __construct(private readonly CacheManager $cache) {}

    public function add(string ...$tags): void
    {
        $missing = array_values(array_unique(array_filter($tags, fn (string $tag) => ! isset($this->tags[$tag]) && ! isset($this->known[$tag]))));
        if ($missing !== []) {
            $this->known = [...$this->known, ...$this->cache->tagVersions($missing)];
        }

        foreach ($tags as $tag) {
            $this->tags[$tag] ??= $this->known[$tag];
        }
    }

    /**
     * Versions read earlier in the request, before any data; add() uses them instead of reading again.
     *
     * @param  array<string, string>  $versions
     */
    public function prime(array $versions): void
    {
        $this->known = [...$this->known, ...$versions];
    }

    /** @return array<string, string> */
    public function all(): array
    {
        return $this->tags;
    }

    public function reset(): void
    {
        $this->tags = $this->known = [];
    }
}
