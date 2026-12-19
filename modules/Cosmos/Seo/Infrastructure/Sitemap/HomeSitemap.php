<?php

declare(strict_types=1);

namespace Cosmos\Seo\Infrastructure\Sitemap;

use Cosmos\Seo\Application\Sitemap\SitemapProvider;
use Cosmos\Seo\Application\Sitemap\SitemapUrl;
use Illuminate\Routing\Router;

final readonly class HomeSitemap implements SitemapProvider
{
    public function __construct(private Router $router) {}

    public function urls(): iterable
    {
        foreach ($this->router->getRoutes()->get('GET') as $route) {
            if ($route->uri() === '/') {
                return [new SitemapUrl('/')];
            }
        }

        return [];
    }
}
