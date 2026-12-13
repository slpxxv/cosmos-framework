<?php

declare(strict_types=1);

namespace Cosmos\Backend\Tests;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SystemToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->app->instance(CacheManager::class, new CacheManager(
            $this->app['cache']->store(),
            $this->app->make(ModuleRegistry::class),
            sys_get_temp_dir().'/cosmos-cache-test-'.uniqid().'.json',
        ));
        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');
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
