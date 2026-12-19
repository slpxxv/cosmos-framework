<?php

declare(strict_types=1);

namespace Cosmos\Seo\Infrastructure\Sitemap;

use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Seo\Application\Sitemap\SitemapFilter;
use Cosmos\Seo\Application\Sitemap\SitemapProvider;
use Cosmos\Seo\Application\Sitemap\SitemapUrl;
use Cosmos\UrlRewrite\Infrastructure\Persistence\UrlRewriteRecord;
use Illuminate\Contracts\Container\Container;

final readonly class FriendlyUrlSitemap implements SitemapProvider
{
    public function __construct(
        private ModuleRegistry $modules,
        private Container $container,
    ) {}

    public function urls(): iterable
    {
        foreach ($this->modules->collect('url_handlers.php') as $handlers) {
            foreach ($handlers as $type => $class) {
                $handler = $this->container->make($class);
                $chunks = UrlRewriteRecord::query()->where('entity_type', $type)->lazyById(1000)->chunk(1000);

                foreach ($chunks as $records) {
                    $records = $records->collect();
                    $visible = $handler instanceof SitemapFilter
                        ? array_flip($handler->sitemapIds($records->pluck('entity_id')->all()))
                        : null;

                    foreach ($records as $record) {
                        if ($visible === null || isset($visible[$record->entity_id])) {
                            yield new SitemapUrl('/'.$record->path, $record->updated_at);
                        }
                    }
                }
            }
        }
    }
}
