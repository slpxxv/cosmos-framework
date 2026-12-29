<?php

declare(strict_types=1);

namespace Cosmos\User\Tests;

use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Cosmos\User\Infrastructure\Persistence\RoleRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class UsersAdminTest extends TestCase
{
    use RefreshDatabase;

    private AdminUserRecord $root;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = $this->signInAdmin();
    }

    public function test_grid_lists_filters_and_sorts(): void
    {
        $this->createAdmin('zed@example.com');

        $this->get('/admin/users')->assertOk()->assertSee('root@example.com')->assertSee('zed@example.com');
        $this->get('/admin/users?q=zed')->assertOk()->assertSee('zed@example.com')->assertSee('1 record');
        $this->get('/admin/users?filter[email]=root')->assertOk()->assertDontSee('zed@example.com')->assertSee('1 record');
        $this->get('/admin/users?sort=password&dir=asc')->assertOk();
    }

    public function test_grid_loads_filter_options_once_per_request(): void
    {
        foreach (range(1, 5) as $i) {
            $this->createAdmin("user{$i}@example.com");
        }
        DB::enableQueryLog();

        $this->get('/admin/users')->assertOk();

        $options = array_filter(DB::getQueryLog(), fn (array $q) => preg_match('/^select "name", "id" from "admin_roles"/', $q['query']) === 1);
        $this->assertCount(1, $options);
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
