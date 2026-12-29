<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cosmos\Config\Application\Service\SaveSettings;
use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\PageCache\CachePage;
use Cosmos\Framework\PageCache\PageTags;
use Cosmos\Framework\PageCache\VaryCookie;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class PageCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useFixtureModules('segment');
    }

    public function test_guest_page_is_stored_once_and_holds_no_session_data(): void
    {
        $this->get('/')->assertOk()->assertHeader('X-Cosmos-Cache', 'MISS')->assertDontSee('csrf-token');

        $hit = $this->get('/')->assertHeader('X-Cosmos-Cache', 'HIT');
        $this->assertSame([], $hit->headers->getCookies());
    }

    public function test_settings_change_flushes_pages(): void
    {
        $this->get('/');
        $this->app->make(SaveSettings::class)->handle('design', ['theme/frontend' => 'Cosmos/blank']);
        $this->app->forgetScopedInstances();

        $this->get('/')->assertHeader('X-Cosmos-Cache', 'MISS')->assertDontSee('orbit.css', false);
    }

    public function test_each_segment_has_its_own_copy_and_forged_cookies_are_ignored(): void
    {
        $this->get('/');

        $cookie = (string) $this->get('/_private', ['X-Wholesale' => '1'])->getCookie(VaryCookie::NAME, false)?->getValue();
        $this->assertSame(['wholesale' => '1'], new VaryCookie((string) config('app.key'))->decode($cookie));

        $this->withUnencryptedCookie(VaryCookie::NAME, $cookie)->get('/', ['X-Wholesale' => '1'])->assertHeader('X-Cosmos-Cache', 'MISS');

        $forged = new VaryCookie('another-key')->encode(['wholesale' => '1'], time() + 60);
        $this->withUnencryptedCookie(VaryCookie::NAME, $forged)->get('/')->assertHeader('X-Cosmos-Cache', 'HIT');
    }

    public function test_tag_versions_are_read_in_one_query(): void
    {
        config(['cache.default' => 'database']);
        Schema::create('cache', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });
        Route::middleware('web')->get('/_tagged', function (PageTags $tags, Request $request): string {
            $tags->add('a:1', 'a:2', 'a:3', 'a:4');
            $request->attributes->set(CachePage::CACHEABLE, 60);

            return 'tagged';
        });
        $this->forgetCache();

        DB::enableQueryLog();
        $this->get('/_tagged')->assertHeader('X-Cosmos-Cache', 'MISS');
        $this->assertCount(1, $this->tagQueries());

        DB::flushQueryLog();
        $this->app->forgetScopedInstances();
        $this->get('/_tagged')->assertHeader('X-Cosmos-Cache', 'HIT');
        $this->assertCount(1, $this->tagQueries());

        $this->app->make(CacheManager::class)->flushTags('a:3');
        DB::flushQueryLog();
        $this->app->forgetScopedInstances();
        $this->get('/_tagged')->assertHeader('X-Cosmos-Cache', 'MISS');
        $this->assertCount(1, $this->tagQueries());
        $this->get('/_tagged')->assertHeader('X-Cosmos-Cache', 'HIT');
    }

    public function test_generations_of_core_types_are_read_together(): void
    {
        config(['cache.default' => 'database']);
        Schema::create('cache', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });
        $this->forgetCache();
        $cache = $this->app->make(CacheManager::class);

        DB::enableQueryLog();
        foreach (['config', 'layout', 'structure', 'page'] as $type) {
            $cache->get($type, 'key');
        }

        $reads = array_filter(DB::getQueryLog(), fn (array $q) => str_contains(implode(' ', array_map(strval(...), $q['bindings'])), ':generation'));
        $this->assertCount(1, $reads);
    }

    public function test_admin_requests_do_not_look_up_the_page_cache(): void
    {
        config(['cache.default' => 'database']);
        Schema::create('cache', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });
        $this->forgetCache();

        DB::enableQueryLog();
        $this->get('/admin/login')->assertOk()->assertHeaderMissing('X-Cosmos-Cache');

        $lookups = array_filter(DB::getQueryLog(), fn (array $q) => preg_match('/cosmos:page:\d+:[0-9a-f]{64}/', implode(' ', array_map(strval(...), $q['bindings']))) === 1);
        $this->assertSame([], $lookups);
    }

    public function test_tracking_parameters_share_one_copy(): void
    {
        $this->get('/?utm_source=newsletter&fbclid=IwAR0123456789')->assertHeader('X-Cosmos-Cache', 'MISS');

        $this->get('/')->assertHeader('X-Cosmos-Cache', 'HIT');
        $this->get('/?gclid=abcdefgh12345')->assertHeader('X-Cosmos-Cache', 'HIT');
        $this->get('/?utm_campaign=spring')->assertHeader('X-Cosmos-Cache', 'HIT');
        $this->get('/?color=red&utm_source=x')->assertHeader('X-Cosmos-Cache', 'MISS');
        $this->get('/?color=red')->assertHeader('X-Cosmos-Cache', 'HIT');
    }

    public function test_a_page_that_prints_a_tracking_parameter_is_not_shared(): void
    {
        Route::middleware('web')->get('/_echo', function (Request $request): string {
            $request->attributes->set(CachePage::CACHEABLE, 60);

            return 'Link: '.e($request->fullUrl());
        });

        $this->get('/_echo?utm_source=first')->assertHeaderMissing('X-Cosmos-Cache');
        $this->get('/_echo?utm_source=second')->assertSee('utm_source=second')->assertHeaderMissing('X-Cosmos-Cache');
        $this->get('/_echo')->assertHeader('X-Cosmos-Cache', 'MISS')->assertDontSee('utm_source');
        $this->get('/_echo?utm_source=third')->assertHeader('X-Cosmos-Cache', 'HIT')->assertDontSee('utm_source');
    }

    private function forgetCache(): void
    {
        $this->app->forgetInstance(CacheManager::class);
        $this->app->forgetInstance('cache.store');
    }

    /** @return list<array<string, mixed>> */
    private function tagQueries(): array
    {
        return array_values(array_filter(DB::getQueryLog(), fn (array $q) => str_starts_with($q['query'], 'select')
            && str_contains(implode(' ', array_map(strval(...), $q['bindings'])), 'cosmos:tag:')));
    }

    protected function defineRoutes($router): void
    {
        Route::middleware('web')->get('/_private', fn () => 'private');
    }
}
