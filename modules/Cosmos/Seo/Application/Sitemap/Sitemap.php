<?php

declare(strict_types=1);

namespace Cosmos\Seo\Application\Sitemap;

use Cosmos\Framework\Module\ModuleRegistry;
use Illuminate\Contracts\Container\Container;

final readonly class Sitemap
{
    public function __construct(
        private ModuleRegistry $modules,
        private Container $container,
    ) {}

    /** @return array<string, SitemapUrl> */
    public function urls(): array
    {
        $urls = [];
        foreach ($this->modules->collect('sitemap.php') as $providers) {
            foreach ($providers as $class) {
                foreach ($this->container->make($class)->urls() as $url) {
                    $urls['/'.ltrim($url->path, '/')] ??= $url;
                }
            }
        }

        return $urls;
    }
}
