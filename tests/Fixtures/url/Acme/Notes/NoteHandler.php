<?php

declare(strict_types=1);

namespace Acme\Notes;

use Cosmos\Framework\View\Result\Page;
use Cosmos\Seo\Application\Sitemap\SitemapFilter;
use Cosmos\UrlRewrite\UI\Http\UrlHandler;
use Illuminate\Http\Request;

final class NoteHandler implements SitemapFilter, UrlHandler
{
    public function sitemapIds(array $entityIds): array
    {
        return array_values(array_diff($entityIds, [13]));
    }

    public function handle(Request $request, int $entityId): Page
    {
        return Page::make('note_view')->title("note {$entityId}")->tag("note:{$entityId}")->cacheable();
    }
}
