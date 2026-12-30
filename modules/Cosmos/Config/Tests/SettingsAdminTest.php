<?php

declare(strict_types=1);

namespace Cosmos\Config\Tests;

use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\User\Application\Service\SaveRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SettingsAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_edit_page_lists_sections_and_fields(): void
    {
        $this->signInAdmin();

        $this->get('/admin/config')
            ->assertOk()
            ->assertSee('general/site/name')
            ->assertSee('Design')
            ->assertSee('data-unsaved-bar', false)
            ->assertSee(route('admin.config.edit', 'design'), false);
    }

    public function test_save_and_inherit(): void
    {
        $this->signInAdmin();

        $this->post('/admin/config/general', ['groups' => ['site' => ['name' => 'Nebula']], 'inherit' => ['locale' => ['code' => '1']]])
            ->assertRedirect('/admin/config/general');
        $this->assertSame('Nebula', $this->app->make(ScopeConfig::class)->getValue('general/site/name'));

        $this->post('/admin/config/general', ['inherit' => ['site' => ['name' => '1']]]);
        $this->app->make(ScopeConfig::class)->forget();
        $this->assertSame('Cosmos', $this->app->make(ScopeConfig::class)->getValue('general/site/name'));
    }

    public function test_validation_errors_are_keyed_by_field(): void
    {
        $this->signInAdmin();

        $this->from('/admin/config/general')
            ->post('/admin/config/general', ['groups' => ['site' => ['name' => '']]])
            ->assertSessionHasErrors('groups.site.name');
    }

    public function test_sections_respect_acl(): void
    {
        $this->createAdmin();
        $role = $this->app->make(SaveRole::class)->handle(null, 'General only', false, ['Cosmos_Config::config', 'Cosmos_Config::general']);
        $this->signInAdmin('limited@example.com', $role->id);

        $this->get('/admin/config/general')->assertOk()->assertDontSee('Developer');
        $this->get('/admin/config/dev')->assertNotFound();
        $this->post('/admin/config/dev', ['groups' => ['debug' => ['template_hints_admin' => '1']]])->assertNotFound();
    }
}
