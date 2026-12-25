<?php

declare(strict_types=1);

namespace Cosmos\Seo\Tests;

use Cosmos\Config\Application\Service\SaveSettings;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleState;
use Cosmos\UrlRewrite\Application\Service\UrlRewriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'https://shop.test']);
        $root = dirname(__DIR__, 4);
        require_once $root.'/tests/Fixtures/url/Acme/Notes/NoteHandler.php';
        $this->app->instance(ModuleRegistry::class, new ModuleRegistry(
            [$root.'/modules', $root.'/tests/Fixtures/url'],
            new ModuleState('/nonexistent'),
        ));
    }

    public function test_sitemap_lists_home_and_published_friendly_urls(): void
    {
        $rewriter = $this->app->make(UrlRewriter::class);
        $rewriter->assign('note', 1, 'first');

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8')->getContent();
        $this->assertStringContainsString('<loc>https://shop.test/</loc>', $xml);
        $this->assertStringContainsString('<loc>https://shop.test/first</loc>', $xml);

        $rewriter->assign('note', 13, 'draft');
        $rewriter->assign('note', 2, 'second');
        $this->get('/sitemap.xml')->assertSee('/second</loc>', false)->assertDontSee('draft');
        $this->get('/sitemap-2.xml')->assertNotFound();
    }

    public function test_robots_txt_comes_from_settings_and_sets_no_cookies(): void
    {
        $response = $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://shop.test/sitemap.xml');
        $this->assertSame([], $response->headers->getCookies());

        $this->app->make(SaveSettings::class)->handle('seo', ['robots/content' => "User-agent: *\nDisallow: /", 'sitemap/enabled' => '0']);

        $this->get('/robots.txt')->assertSee('Disallow: /')->assertDontSee('Sitemap:');
        $this->get('/sitemap.xml')->assertNotFound();
    }

    public function test_public_pages_have_one_canonical_address(): void
    {
        $this->app->make(UrlRewriter::class)->assign('note', 1, 'first');

        $this->get('/FIRST?utm_source=x')->assertSee('<link rel="canonical" href="https://shop.test/first" />', false);
        $this->get('/first?page=3')->assertSee('href="https://shop.test/first?page=3"', false);
        $this->get('/')->assertSee('href="https://shop.test/"', false);
        $this->get('/admin/login')->assertDontSee('canonical');
    }
}
