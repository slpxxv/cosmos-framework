<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleState;
use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GridExtensionTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_module_adds_a_column_to_another_modules_grid(): void
    {
        $root = dirname(__DIR__, 2);
        require_once $root.'/tests/Fixtures/grid/Acme/GridExt/IdColumn.php';
        $this->app->instance(ModuleRegistry::class, new ModuleRegistry(
            [$root.'/modules', $root.'/tests/Fixtures/grid'],
            new ModuleState('/nonexistent'),
        ));

        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');

        $this->get('/admin/users')->assertOk()->assertSee('root@example.com')->assertSee('External reference');
    }
}
