<?php

declare(strict_types=1);

namespace Cosmos\Seo\Application\Sitemap;

interface SitemapProvider
{
    /** @return iterable<SitemapUrl> */
    public function urls(): iterable;
}
