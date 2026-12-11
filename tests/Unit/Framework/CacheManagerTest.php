<?php

declare(strict_types=1);

namespace Tests\Unit\Framework;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleState;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\Repository;
use PHPUnit\Framework\TestCase;

final class CacheManagerTest extends TestCase
{
    private string $stateFile;

    private CacheManager $cache;

    protected function setUp(): void
    {
        $this->stateFile = sys_get_temp_dir().'/cosmos-cache-'.uniqid().'.json';
        $modules = new ModuleRegistry(sys_get_temp_dir().'/none', new ModuleState('/nonexistent'));
        $this->cache = new CacheManager(new Repository(new ArrayStore), $modules, $this->stateFile);
    }

    protected function tearDown(): void
    {
        @unlink($this->stateFile);
    }

    public function test_flush_drops_only_the_given_type(): void
    {
        $this->cache->remember('config', 'a', fn () => 1);
        $this->cache->remember('layout', 'a', fn () => 1);

        $this->cache->flush('config');

        $this->assertSame(2, $this->cache->remember('config', 'a', fn () => 2));
        $this->assertSame(1, $this->cache->remember('layout', 'a', fn () => 2));
    }

    public function test_disabled_type_is_not_cached(): void
    {
        $this->cache->setEnabled('layout', false);
        $this->cache->remember('layout', 'x', fn () => 'first');

        $this->assertSame('second', $this->cache->remember('layout', 'x', fn () => 'second'));
        $this->assertFalse($this->cache->isEnabled('layout'));
    }

    public function test_invalidated_flag_is_cleared_by_flush(): void
    {
        $this->cache->invalidate('config');
        $this->assertTrue($this->cache->isInvalidated('config'));

        $this->cache->flush('config');
        $this->assertFalse($this->cache->isInvalidated('config'));
    }
}
