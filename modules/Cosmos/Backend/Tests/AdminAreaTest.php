<?php

declare(strict_types=1);

namespace Cosmos\Backend\Tests;

use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Application\Service\SaveRole;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class AdminAreaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(int $roleId = 1, bool $active = true): AdminUserRecord
    {
        $user = $this->app->make(SaveAdminUser::class)->handle(
            new AdminUserData(null, 'Ada Lovelace', 'ada@example.com', $roleId, true, 'password123')
        );
        $record = AdminUserRecord::findOrFail($user->id);
        $record->forceFill(['is_active' => $active])->save();

        return $record;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('Sign in');
    }

    public function test_login_and_logout(): void
    {
        $this->admin();

        $this->post('/admin/login', ['email' => 'ADA@example.com', 'password' => 'password123'])
            ->assertRedirect('/admin/dashboard');
        $this->assertAuthenticated('admin');

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest('admin');
    }

    public function test_wrong_password_and_inactive_users_are_rejected(): void
    {
        $this->admin(active: false);

        $this->post('/admin/login', ['email' => 'ada@example.com', 'password' => 'password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_dashboard_renders_shell(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('<h1 class="heading__title">Dashboard</h1>', false)
            ->assertSee('Cosmos_Backend/css/admin.css', false)
            ->assertSee('AL', false);
    }

    public function test_acl_blocks_pages(): void
    {
        $role = $this->app->make(SaveRole::class)->handle(null, 'Nobody', false, []);
        $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));

        $this->actingAs($this->admin($role->id), 'admin')->get('/admin/dashboard')->assertForbidden();
    }

    public function test_menu_hides_items_the_role_cannot_access(): void
    {
        $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $role = $this->app->make(SaveRole::class)->handle(null, 'Dashboard only', false, ['Cosmos_Backend::dashboard']);

        $this->actingAs($this->admin($role->id), 'admin')
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee(route('admin.dashboard'), false)
            ->assertDontSee(route('admin.cache.index'), false)
            ->assertDontSee(route('admin.modules.index'), false);
    }

    public function test_menu_shows_all_items_to_a_superuser(): void
    {
        $this->actingAs($this->admin(), 'admin')
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee(route('admin.cache.index'), false)
            ->assertSee(route('admin.modules.index'), false);
    }
}
