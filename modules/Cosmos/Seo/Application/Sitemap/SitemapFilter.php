<?php

declare(strict_types=1);

namespace Cosmos\Seo\Application\Sitemap;

interface SitemapFilter
{
    /**
     * @param  list<int>  $entityIds
     * @return list<int>
     */
    public function sitemapIds(array $entityIds): array;
}
