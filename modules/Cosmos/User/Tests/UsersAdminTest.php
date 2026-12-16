<?php

declare(strict_types=1);

namespace Cosmos\User\Tests;

use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Cosmos\User\Infrastructure\Persistence\RoleRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class UsersAdminTest extends TestCase
{
    use RefreshDatabase;

    private AdminUserRecord $root;

    protected function setUp(): void
    {
        parent::setUp();
        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->root = AdminUserRecord::findOrFail($user->id);
        $this->actingAs($this->root, 'admin');
    }

    public function test_grid_lists_filters_and_sorts(): void
    {
        $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Zed', 'zed@example.com', 1, true, 'password123'));

        $this->get('/admin/users')->assertOk()->assertSee('root@example.com')->assertSee('zed@example.com');
        $this->get('/admin/users?q=zed')->assertOk()->assertSee('zed@example.com')->assertSee('1 record');
        $this->get('/admin/users?filter[email]=root')->assertOk()->assertDontSee('zed@example.com')->assertSee('1 record');
        $this->get('/admin/users?sort=password&dir=asc')->assertOk();
    }

    public function test_create_requires_current_password(): void
    {
        $payload = ['name' => 'New', 'email' => 'new@example.com', 'role_id' => 1, 'is_active' => 1, 'password' => 'secret-123', 'password_confirmation' => 'secret-123'];

        $this->post('/admin/users', $payload + ['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        $this->post('/admin/users', $payload + ['current_password' => 'password123'])->assertRedirect();

        $this->assertDatabaseHas('admin_users', ['email' => 'new@example.com', 'is_active' => true]);
    }

    public function test_cannot_delete_self(): void
    {
        $this->delete("/admin/users/{$this->root->id}")->assertRedirect();
        $this->assertDatabaseHas('admin_users', ['id' => $this->root->id]);
    }

    public function test_role_with_selected_resources(): void
    {
        $this->post('/admin/roles', [
            'name' => 'Editors',
            'access' => 'custom',
            'resources' => ['Cosmos_Config::config', 'Cosmos_Config::general'],
            'current_password' => 'password123',
        ])->assertRedirect();

        $role = RoleRecord::where('name', 'Editors')->firstOrFail();
        $this->assertFalse($role->all_resources);
        $this->assertSame(['Cosmos_Config::config', 'Cosmos_Config::general'], $role->resources);

        $this->get("/admin/roles/{$role->id}/edit")->assertOk()->assertSee('Cosmos_Theme::design');
    }

    public function test_dashboard_shows_recent_sign_ins_widget(): void
    {
        $this->root->forceFill(['last_login_at' => now()])->save();

        $this->get('/admin/dashboard')->assertOk()->assertSee('Recent sign-ins')->assertSee('root@example.com');
    }
}
