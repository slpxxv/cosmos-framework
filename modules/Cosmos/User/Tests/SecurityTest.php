<?php

declare(strict_types=1);

namespace Cosmos\User\Tests;

use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Application\Service\SaveRole;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Cosmos\User\Infrastructure\Persistence\RoleRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SecurityTest extends TestCase
{
    use RefreshDatabase;

    private AdminUserRecord $root;

    private AdminUserRecord $manager;

    private int $managerRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = $this->user('root@example.com', 1);
        $this->managerRole = $this->app->make(SaveRole::class)
            ->handle(null, 'Managers', false, ['Cosmos_User::users_manage', 'Cosmos_User::roles_manage'])->id;
        $this->manager = $this->user('manager@example.com', $this->managerRole);
    }

    private function user(string $email, int $role): AdminUserRecord
    {
        $saved = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'T', $email, $role, true, 'password123'));

        return AdminUserRecord::findOrFail($saved->id);
    }

    private function payload(string $email, int $role, ?string $password = 'password456'): array
    {
        return [
            'name' => 'X', 'email' => $email, 'role_id' => $role, 'is_active' => 1,
            'password' => $password, 'password_confirmation' => $password, 'current_password' => 'password123',
        ];
    }

    public function test_cannot_create_a_user_with_more_access(): void
    {
        $this->actingAs($this->manager, 'admin')->post('/admin/users', $this->payload('evil@example.com', 1));

        $this->assertDatabaseMissing('admin_users', ['email' => 'evil@example.com']);
    }

    public function test_cannot_take_over_or_delete_a_stronger_account(): void
    {
        $this->user('second-root@example.com', 1);
        $before = $this->root->password;

        $this->actingAs($this->manager, 'admin');
        $this->put("/admin/users/{$this->root->id}", $this->payload('root@example.com', $this->managerRole));
        $this->delete("/admin/users/{$this->root->id}");

        $this->assertSame($before, $this->root->fresh()->password);
        $this->assertSame(1, $this->root->fresh()->role_id);
    }

    public function test_cannot_escalate_through_roles(): void
    {
        $this->actingAs($this->manager, 'admin');

        $this->put("/admin/roles/{$this->managerRole}", ['name' => 'Managers', 'access' => 'all', 'current_password' => 'password123']);
        $this->post('/admin/roles', ['name' => 'Cfg', 'access' => 'custom', 'resources' => ['Cosmos_Config::general'], 'current_password' => 'password123']);

        $this->assertFalse(RoleRecord::findOrFail($this->managerRole)->all_resources);
        $this->assertDatabaseMissing('admin_roles', ['name' => 'Cfg']);
    }

    public function test_can_manage_access_within_own(): void
    {
        $this->actingAs($this->manager, 'admin')->post('/admin/users', $this->payload('peer@example.com', $this->managerRole));

        $this->assertDatabaseHas('admin_users', ['email' => 'peer@example.com']);
    }

    public function test_password_change_ends_other_sessions_but_not_the_own_one(): void
    {
        $this->post('/admin/login', ['email' => 'root@example.com', 'password' => 'password123'])->assertRedirect();
        $this->put("/admin/users/{$this->root->id}", $this->payload('root@example.com', 1))->assertRedirect();
        $this->app['auth']->forgetGuards();
        $this->get('/admin/users')->assertOk();

        AdminUserRecord::findOrFail($this->root->id)->forceFill(['password' => 'password789'])->save();
        $this->app['auth']->forgetGuards();

        $this->get('/admin/users')->assertRedirect('/admin/login');
    }

    public function test_security_headers(): void
    {
        $this->get('/admin/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeaderMissing('X-Robots-Tag');
    }
}
