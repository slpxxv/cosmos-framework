<?php

declare(strict_types=1);

namespace Cosmos\Home\Tests;

use Cosmos\Config\Application\Service\SaveSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renders_in_orbit_theme_with_inherited_files(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('/static/frontend/Cosmos/orbit/css/styles.css', false)
            ->assertSee('theme: Cosmos/orbit', false);

        $this->get('/static/frontend/Cosmos/orbit/css/styles.css')->assertOk();
    }

    public function test_switching_theme_in_settings(): void
    {
        $this->app->make(SaveSettings::class)->handle('design', ['theme/frontend' => 'Cosmos/blank']);

        $this->get('/')
            ->assertOk()
            ->assertSee('/static/frontend/Cosmos/blank/css/styles.css', false)
            ->assertDontSee('orbit.css', false)
            ->assertSee('footer__copy', false);
    }

    public function test_template_hints(): void
    {
        $this->app->make(SaveSettings::class)->handle('dev', ['debug/template_hints_frontend' => '1']);

        $this->get('/')->assertSee('cosmos-hint', false)->assertSee('Cosmos/Home/view/frontend/templates/intro.blade.php', false);
    }
}
