<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cosmos\Framework\Cache\CacheManager;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class CachePruneTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_store_loses_expired_and_flushed_entries(): void
    {
        config(['cache.default' => 'database']);
        Schema::create('cache', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
        });
        $cache = $this->freshCache();

        Cache::put('other', 'kept', 60);
        Cache::put('gone', 'expired', 60);
        DB::table('cache')->where('key', 'like', '%gone')->update(['expiration' => time() - 1]);
        $cache->remember('layout', 'old', fn () => 'value');
        $cache->put('page', 'old', 'value', 3600);
        $cache->flushTags('a:1');
        $cache->flush('layout', 'page');
        $cache->remember('layout', 'new', fn () => 'value');

        $this->artisan('cosmos:cache:prune')->expectsOutput('Deleted entries: 3')->assertSuccessful();

        $this->assertSame('kept', Cache::get('other'));
        $this->assertSame('value', $cache->get('layout', 'new'));
        $this->assertNotSame('', $cache->tagVersion('a:1'));
        $this->assertSame(0, DB::table('cache')->where('key', 'like', '%:old')->count());
        $this->assertSame(2, DB::table('cache')->where('key', 'like', '%:generation')->count());
    }

    public function test_file_store_loses_expired_files(): void
    {
        $directory = sys_get_temp_dir().'/cosmos-prune-'.bin2hex(random_bytes(4));
        config(['cache.default' => 'file', 'cache.stores.file.path' => $directory]);
        $cache = $this->freshCache();

        try {
            Cache::put('gone', 'expired', 1);
            $cache->flushTags('a:1');
            $this->travel(5)->seconds();
            $files = File::allFiles($directory);
            foreach ($files as $file) {
                $content = File::get($file->getPathname());
                if ((int) substr($content, 0, 10) < 9999999999) {
                    File::put($file->getPathname(), (time() - 10).substr($content, 10));
                }
            }

            $this->artisan('cosmos:cache:prune')->expectsOutput('Deleted entries: 1')->assertSuccessful();

            $this->assertNotSame('', $cache->tagVersion('a:1'));
            $this->assertCount(1, File::allFiles($directory));
        } finally {
            File::deleteDirectory($directory);
        }
    }

    public function test_pruning_is_scheduled_daily_and_can_be_turned_off(): void
    {
        $this->assertContains('cosmos_cache_prune', $this->scheduled());

        config(['cosmos.schedule' => ['cosmos_cache_prune' => false]]);
        $this->app->forgetInstance(Schedule::class);

        $this->assertNotContains('cosmos_cache_prune', $this->scheduled());
    }

    /** @return list<?string> */
    private function scheduled(): array
    {
        return array_map(fn ($event) => $event->description, $this->app->make(Schedule::class)->events());
    }

    private function freshCache(): CacheManager
    {
        $this->app->forgetInstance(CacheManager::class);
        $this->app->forgetInstance('cache.store');

        return $this->app->make(CacheManager::class);
    }
}
