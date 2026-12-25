<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

final class AdminPasswordRulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Password::defaults(fn () => Password::min(12));
    }

    protected function tearDown(): void
    {
        Password::$defaultCallback = null;

        parent::tearDown();
    }

    public function test_the_command_uses_the_default_password_rules(): void
    {
        $this->artisan('cosmos:admin:create', ['email' => 'new@example.com', '--password' => 'password123'])
            ->expectsOutputToContain('12 characters')
            ->assertFailed();
        $this->assertFalse(AdminUserRecord::query()->where('email', 'new@example.com')->exists());

        $this->artisan('cosmos:admin:create', ['email' => 'new@example.com', '--password' => 'password1234'])
            ->assertSuccessful();
    }

    public function test_the_user_form_uses_the_default_password_rules(): void
    {
        $root = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($root->id), 'admin');

        $this->get(route('admin.users.create'))->assertOk()->assertSee('At least 12 characters.');

        $data = [
            'name' => 'New',
            'email' => 'new@example.com',
            'role_id' => 1,
            'is_active' => 1,
            'current_password' => 'password123',
        ];

        $this->post(route('admin.users.store'), $data + ['password' => 'password123', 'password_confirmation' => 'password123'])
            ->assertSessionHasErrors('password');
        $this->assertFalse(AdminUserRecord::query()->where('email', 'new@example.com')->exists());

        $this->post(route('admin.users.store'), $data + ['password' => 'password1234', 'password_confirmation' => 'password1234'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(AdminUserRecord::query()->where('email', 'new@example.com')->exists());
    }
}
