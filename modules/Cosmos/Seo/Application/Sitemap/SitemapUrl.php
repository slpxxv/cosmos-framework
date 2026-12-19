<?php

declare(strict_types=1);

namespace Cosmos\Seo\Application\Sitemap;

use DateTimeInterface;

final readonly class SitemapUrl
{
    public function __construct(
        public string $path,
        public ?DateTimeInterface $lastModified = null,
    ) {}
}
