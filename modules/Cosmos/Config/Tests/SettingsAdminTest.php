<?php

declare(strict_types=1);

namespace Cosmos\Config\Tests;

use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Application\Service\SaveRole;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SettingsAdminTest extends TestCase
{
    use RefreshDatabase;

    private function signIn(int $roleId = 1, string $email = 'root@example.com'): void
    {
        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', $email, $roleId, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');
    }

    public function test_edit_page_lists_sections_and_fields(): void
    {
        $this->signIn();

        $this->get('/admin/config')
            ->assertOk()
            ->assertSee('general/site/name')
            ->assertSee('Design')
            ->assertSee('form="config-form"', false);
    }

    public function test_save_and_inherit(): void
    {
        $this->signIn();

        $this->post('/admin/config/general', ['groups' => ['site' => ['name' => 'Nebula']], 'inherit' => ['locale' => ['code' => '1']]])
            ->assertRedirect('/admin/config/general');
        $this->assertSame('Nebula', $this->app->make(ScopeConfig::class)->getValue('general/site/name'));

        $this->post('/admin/config/general', ['inherit' => ['site' => ['name' => '1']]]);
        $this->app->make(ScopeConfig::class)->forget();
        $this->assertSame('Cosmos', $this->app->make(ScopeConfig::class)->getValue('general/site/name'));
    }

    public function test_validation_errors_are_keyed_by_field(): void
    {
        $this->signIn();

        $this->from('/admin/config/general')
            ->post('/admin/config/general', ['groups' => ['site' => ['name' => '']]])
            ->assertSessionHasErrors('groups.site.name');
    }

    public function test_sections_respect_acl(): void
    {
        $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $role = $this->app->make(SaveRole::class)->handle(null, 'General only', false, ['Cosmos_Config::config', 'Cosmos_Config::general']);
        $this->signIn($role->id, 'limited@example.com');

        $this->get('/admin/config/general')->assertOk()->assertDontSee('Developer');
        $this->get('/admin/config/dev')->assertNotFound();
        $this->post('/admin/config/dev', ['groups' => ['debug' => ['template_hints_admin' => '1']]])->assertNotFound();
    }
}
