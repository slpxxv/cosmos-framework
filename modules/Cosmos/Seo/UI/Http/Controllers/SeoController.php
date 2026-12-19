<?php

declare(strict_types=1);

namespace Cosmos\Seo\UI\Http\Controllers;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Seo\Application\Sitemap\Sitemap;
use Cosmos\Seo\Application\Sitemap\SitemapUrl;
use Cosmos\Seo\Infrastructure\Url\SiteUrl;
use Illuminate\Http\Response;

final readonly class SeoController
{
    private const int PER_FILE = 50000;

    public function __construct(
        private ScopeConfig $config,
        private SiteUrl $site,
        private CacheManager $cache,
    ) {}

    public function robots(): Response
    {
        $body = rtrim(str_replace("\r", '', (string) $this->config->getValue('seo/robots/content')));
        if ($this->config->isSetFlag('seo/sitemap/enabled')) {
            $body .= "\n\nSitemap: ".$this->site->to('sitemap.xml');
        }

        return new Response($body."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function sitemap(Sitemap $sitemap, ?int $file = null): Response
    {
        abort_unless($this->config->isSetFlag('seo/sitemap/enabled'), 404);

        $key = 'sitemap:'.$this->cache->tagVersion('sitemap').':'.$file;
        $xml = $this->cache->get('page', $key);
        if ($xml === null) {
            $xml = $this->build($sitemap->urls(), $file);
            $this->cache->put('page', $key, $xml, (int) config('cosmos.page_cache.ttl'));
        }

        return new Response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /** @param array<string, SitemapUrl> $urls */
    private function build(array $urls, ?int $file): string
    {
        $head = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $namespace = 'http://www.sitemaps.org/schemas/sitemap/0.9';
        $files = (int) ceil(count($urls) / self::PER_FILE);

        if ($file === null && $files > 1) {
            $items = '';
            for ($i = 1; $i <= $files; $i++) {
                $items .= '<sitemap><loc>'.e($this->site->to("sitemap-{$i}.xml")).'</loc></sitemap>'."\n";
            }

            return $head."<sitemapindex xmlns=\"{$namespace}\">\n{$items}</sitemapindex>\n";
        }

        abort_if($file !== null && ($file < 1 || $file > $files), 404);
        $items = '';
        foreach (array_slice($urls, (($file ?? 1) - 1) * self::PER_FILE, self::PER_FILE, true) as $path => $url) {
            $modified = $url->lastModified ? '<lastmod>'.$url->lastModified->format(DATE_ATOM).'</lastmod>' : '';
            $items .= '<url><loc>'.e($this->site->to($path)).'</loc>'.$modified."</url>\n";
        }

        return $head."<urlset xmlns=\"{$namespace}\">\n{$items}</urlset>\n";
    }
}
