<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Block;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Cache\CacheType;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;

final class CacheTypes extends Template
{
    public function __construct(FileResolver $files, TemplateEngine $engine, private readonly CacheManager $cache)
    {
        parent::__construct($files, $engine);
    }

    /** @return array<string, CacheType> */
    public function getTypes(): array
    {
        return $this->cache->types();
    }

    public function isEnabled(string $type): bool
    {
        return $this->cache->isEnabled($type);
    }

    public function isInvalidated(string $type): bool
    {
        return $this->cache->isInvalidated($type);
    }
}
