<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cosmos\Config\Application\Service\SaveSettings;
use Cosmos\Framework\Frontend\ComponentLocator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class ReactRendererTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_layout_becomes_a_component_tree(): void
    {
        $page = $this->get('/', ['X-Inertia' => 'true'])->assertOk()->json();

        $this->assertSame('Page', $page['component']);
        $nodes = $this->flatten($page['props']['tree']);

        $this->assertSame('Cosmos_Theme::Footer@Cosmos/orbit', $nodes['copyright']['component']);
        $this->assertSame('Acme_Home::Intro', $nodes['home.intro']['component']);
        $this->assertSame('/admin/dashboard', parse_url($nodes['home.intro']['props']['admin_url'], PHP_URL_PATH));
        $this->assertSame('html', $nodes['header.admin_link']['type']);
        $this->assertStringContainsString('page-layout-1column', $page['props']['head']['bodyClass']);
    }

    public function test_an_error_during_an_inertia_visit_stays_in_the_application(): void
    {
        $response = $this->get('/no-such-page', ['X-Inertia' => 'true'])->assertNotFound()
            ->assertHeader('X-Inertia', 'true')->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeaderMissing('X-Cosmos-Cache');

        $this->assertSame('Page', $response->json('component'));
        $this->assertSame('html', $response->json('props.tree.type'));
        $this->assertStringContainsString('Page not found', $response->json('props.tree.html'));
        $this->assertStringContainsString('--error-bg', $response->json('props.tree.html'));
        $this->assertSame('noindex, nofollow', $response->json('props.head.meta.robots'));
    }

    public function test_a_form_with_an_expired_session_keeps_its_page_and_shows_a_message(): void
    {
        Route::middleware('web')->post('/_form', fn () => throw new TokenMismatchException);

        $this->from('/')->post('/_form', [], ['X-Inertia' => 'true'])
            ->assertStatus(303)->assertRedirect('/')
            ->assertSessionHasErrors(['form' => 'Your session expired. Send the form again.']);
    }

    public function test_a_rate_limited_form_keeps_its_page_but_a_visit_shows_the_error_page(): void
    {
        Route::middleware('web')->post('/_form', fn () => abort(429));
        Route::middleware('web')->get('/_limited', fn () => abort(429));

        $this->from('/')->post('/_form', [], ['X-Inertia' => 'true'])
            ->assertStatus(303)->assertSessionHasErrors('form');
        $this->get('/_limited', ['X-Inertia' => 'true'])->assertStatus(429);
    }

    public function test_a_first_visit_to_a_missing_page_needs_no_javascript_build(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found')
            ->assertDontSee('data-page', false)->assertDontSee('<script', false);
    }

    public function test_first_visit_is_html_and_cached_apart_from_inertia_visits(): void
    {
        $this->get('/')->assertOk()->assertHeader('X-Cosmos-Cache', 'MISS')
            ->assertSee('data-page', false)->assertSee('cosmos_private', false)->assertDontSee('csrf-token');
        $this->get('/')->assertHeader('X-Cosmos-Cache', 'HIT');
        $this->get('/', ['X-Inertia' => 'true'])->assertHeader('X-Cosmos-Cache', 'MISS')->assertHeader('X-Inertia', 'true');
    }

    public function test_small_theme_stylesheets_are_inlined(): void
    {
        $this->get('/')->assertSee('<style data-href="/static/frontend/Cosmos/orbit/css/styles.css', false)
            ->assertSee('media="print"', false);
    }

    public function test_theme_without_its_own_component_uses_the_module_one(): void
    {
        $this->app->make(SaveSettings::class)->handle('design', ['theme/frontend' => 'Cosmos/blank']);

        $nodes = $this->flatten($this->get('/', ['X-Inertia' => 'true'])->json('props.tree'));

        $this->assertSame('Cosmos_Theme::Footer', $nodes['copyright']['component']);
    }

    public function test_every_component_of_modules_and_themes_is_built(): void
    {
        $components = $this->app->make(ComponentLocator::class)->all()['components'];

        $this->assertArrayHasKey('Cosmos_Theme::Footer', $components);
        $this->assertArrayHasKey('Cosmos_Theme::Footer@Cosmos/orbit', $components);
        $this->assertArrayHasKey('Acme_Home::Intro', $components);
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set(['cosmos.frontend.renderer' => 'react', 'inertia.ssr.enabled' => false]);
    }

    /** @return array<string, array<string, mixed>> */
    private function flatten(array $node): array
    {
        $nodes = [$node['name'] => $node];
        foreach ($node['children'] ?? [] as $child) {
            $nodes += $this->flatten($child);
        }

        return $nodes;
    }
}
