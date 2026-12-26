<?php

declare(strict_types=1);

namespace Cosmos\Backend\Tests;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Module\ModuleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SystemToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $stateFile = sys_get_temp_dir().'/cosmos-cache-test-'.uniqid().'.json';
        $this->beforeApplicationDestroyed(function () use ($stateFile): void {
            @unlink($stateFile);
        });
        $this->app->instance(CacheManager::class, new CacheManager(
            $this->app['cache']->store(),
            $this->app->make(ModuleRegistry::class),
            $stateFile,
        ));
        $this->signInAdmin();
    }

    public function test_cache_page_and_mass_actions(): void
    {
        $this->get('/admin/system/cache')->assertOk()->assertSee('Module declarations');

        $this->post('/admin/system/cache/mass', ['action' => 'disable', 'types' => ['layout']])->assertRedirect('/admin/system/cache');
        $this->assertFalse($this->app->make(CacheManager::class)->isEnabled('layout'));

        $this->post('/admin/system/cache/mass', ['action' => 'refresh', 'types' => ['nope']])->assertSessionHasErrors('types.0');
        $this->post('/admin/system/cache/flush')->assertRedirect('/admin/system/cache');
    }

    public function test_modules_page_lists_load_order(): void
    {
        $this->get('/admin/system/modules')->assertOk()->assertSee('Cosmos_Backend')->assertSee('modules/Cosmos/User');
    }
}
