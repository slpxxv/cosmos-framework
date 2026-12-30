<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cosmos\Config\Application\Service\SaveSettings;
use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Framework\View\Theme\ThemeRegistry;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Exceptions\RegisterErrorViewPaths;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

final class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    private string $connection;

    private string $sandbox;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = (string) config('database.default');
        $this->sandbox = sys_get_temp_dir().'/cosmos-errors-'.bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        // The test transaction is rolled back on the working connection.
        config(['database.default' => $this->connection, 'session.driver' => 'array', 'cache.default' => 'array']);
        $this->app->maintenanceMode()->deactivate();
        $this->app['files']->deleteDirectory($this->sandbox);
        parent::tearDown();
    }

    /** @return array<string, array{int, string}> */
    public static function errors(): array
    {
        return [
            '403' => [403, 'Access denied'],
            '404' => [404, 'Page not found'],
            '419' => [419, 'Session expired'],
            '429' => [429, 'Too many requests'],
            '500' => [500, 'Something went wrong'],
            '503' => [503, 'Down for maintenance'],
        ];
    }

    #[DataProvider('errors')]
    public function test_each_error_has_a_standalone_page_in_the_theme_colours(int $status, string $title): void
    {
        $this->get("/_error/{$status}")
            ->assertStatus($status)
            ->assertSee("Error {$status}")
            ->assertSee($title)
            ->assertSee('<meta name="robots" content="noindex, nofollow" />', false)
            ->assertSee('--error-bg: #f4f2ee', false)
            ->assertDontSee('page-header', false)
            ->assertDontSee('<script', false)
            ->assertDontSee('csrf-token', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeaderMissing('X-Cosmos-Cache');
    }

    public function test_an_unknown_address_and_a_failed_token_check_use_the_page(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Go to homepage');

        Route::middleware('web')->post('/_form', fn () => throw new TokenMismatchException);
        $this->post('/_form', [], ['Referer' => 'http://localhost/contact'])
            ->assertStatus(419)
            ->assertSee('href="http://localhost/contact"', false);
    }

    public function test_headers_of_the_exception_are_kept(): void
    {
        Route::middleware(['web', 'throttle:1,1'])->get('/_throttled', fn () => 'ok');

        $this->get('/_throttled')->assertOk();
        $this->get('/_throttled')->assertStatus(429)->assertHeader('Retry-After')->assertSee('Too many requests');
    }

    public function test_json_and_api_responses_are_unchanged(): void
    {
        config(['app.debug' => false]);

        $this->getJson('/no-such-page')->assertNotFound()->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message'])->assertHeaderMissing('X-Robots-Tag');
        Route::middleware('web')->get('/_crash', fn () => throw new RuntimeException('secret detail'));
        $this->getJson('/_crash')->assertServerError()->assertExactJson(['message' => 'Server Error']);
        $this->getJson('/_error/403')->assertForbidden()->assertJsonStructure(['message']);
    }

    public function test_debug_mode_keeps_the_debug_screen(): void
    {
        config(['app.debug' => true]);
        Route::middleware('web')->get('/_crash', fn () => throw new RuntimeException('secret detail'));

        // Only our own pages get the header; the debug screen may quote this file.
        $this->get('/_crash')->assertServerError()->assertSee('secret detail')->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_an_exception_message_is_not_shown(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_crash', fn () => throw new RuntimeException('secret detail'));

        $this->get('/_crash')->assertServerError()->assertSee('Something went wrong')->assertDontSee('secret detail');
    }

    public function test_the_chosen_theme_decides_the_colours(): void
    {
        $this->app->make(SaveSettings::class)->handle('design', ['theme/frontend' => 'Cosmos/blank']);

        $this->get('/no-such-page')->assertNotFound()->assertSee('--error-bg: #fff', false)->assertDontSee('#f4f2ee', false);
    }

    public function test_a_child_theme_overrides_templates_and_colours(): void
    {
        $this->theme('frontend', 'Acme/child', 'Cosmos/orbit', [
            'Cosmos_Theme/templates/error/404.blade.php' => '<main>Lost in {{ $area }}: {{ $status }}</main>',
            'Cosmos_Theme/web/css/error-theme.css' => ':root { --error-bg: #abcdef; }',
        ]);
        $this->app->make(SaveSettings::class)->handle('design', ['theme/frontend' => 'Acme/child']);

        $this->get('/no-such-page')->assertNotFound()->assertSee('Lost in frontend: 404', false)->assertSee('#abcdef', false);
        // Other errors come from the parent themes and the module.
        $this->get('/_error/403')->assertForbidden()->assertSee('Access denied')->assertSee('#abcdef', false);
    }

    public function test_the_application_views_come_before_the_theme(): void
    {
        $this->app['files']->ensureDirectoryExists($this->sandbox.'/views/errors');
        file_put_contents($this->sandbox.'/views/errors/404.blade.php', 'Own page of the application');
        config(['view.paths' => [$this->sandbox.'/views', ...config('view.paths')]]);

        $this->get('/no-such-page')->assertNotFound()->assertSee('Own page of the application');
    }

    public function test_a_broken_theme_template_does_not_take_the_page_down(): void
    {
        config(['app.debug' => false]);
        Exceptions::fake();
        $this->theme('frontend', 'Acme/broken', 'Cosmos/orbit', [
            'Cosmos_Theme/templates/error/content.blade.php' => '{{ $missing->call() }}',
        ]);
        $this->app->make(SaveSettings::class)->handle('design', ['theme/frontend' => 'Acme/broken']);

        $this->get('/_error/500')->assertServerError()->assertSee('Something went wrong');
    }

    public function test_server_error_renders_without_a_database(): void
    {
        config(['app.debug' => false]);
        $this->loseTheDatabase();

        $this->get('/_error/500')->assertServerError()->assertSee('Something went wrong')->assertSee('#f4f2ee', false);
        $this->get('/admin/_error/500')->assertServerError()->assertSee('Something went wrong')->assertSee('#f6f5f2', false);
    }

    public function test_server_error_renders_when_sessions_cannot_be_read(): void
    {
        config(['app.debug' => false, 'session.driver' => 'database']);
        $this->loseTheDatabase();

        $this->get('/no-such-page')->assertServerError()->assertSee('Something went wrong');
    }

    public function test_server_error_renders_without_a_cache(): void
    {
        config(['app.debug' => false]);
        Cache::extend('broken', fn () => throw new RuntimeException('Cache is down'));
        config(['cache.stores.broken' => ['driver' => 'broken'], 'cache.default' => 'broken']);
        Cache::forgetDriver('broken');
        foreach ([CacheManager::class, 'cache.store', ScopeConfig::class] as $instance) {
            $this->app->forgetInstance($instance);
        }
        $this->app->forgetScopedInstances();

        $this->get('/')->assertServerError()->assertSee('Something went wrong')->assertSee('#f4f2ee', false);
    }

    public function test_maintenance_mode_shows_the_page_without_a_database(): void
    {
        $this->loseTheDatabase();
        $this->app->maintenanceMode()->activate(['status' => 503, 'retry' => 60]);

        $this->get('/')->assertStatus(503)->assertHeader('Retry-After', '60')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')->assertSee('Down for maintenance');
    }

    public function test_the_maintenance_page_can_be_rendered_in_advance(): void
    {
        // What "artisan down --render" does, without an exception and without a request of a visitor.
        (new RegisterErrorViewPaths)->__invoke();

        $this->assertStringContainsString('Down for maintenance', view('errors::503', ['retryAfter' => 60])->render());
    }

    public function test_errors_leave_no_session_behind_for_a_guest(): void
    {
        config(['session.driver' => 'database']);
        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity');
        });
        Route::middleware('web')->post('/_form', fn () => throw new TokenMismatchException);

        $this->get('/_error/403')->assertForbidden();
        $this->get('/_error/404')->assertNotFound();
        $this->post('/_form')->assertStatus(419);
        $this->get('/_error/429')->assertStatus(429);
        config(['app.debug' => false]);
        $this->get('/_error/500')->assertServerError();
        $this->assertSame(0, DB::table('sessions')->count());

        $this->withCookie((string) config('session.cookie'), str_repeat('a', 40))->get('/_error/403')->assertForbidden();
        $this->assertSame(1, DB::table('sessions')->count());
    }

    public function test_an_error_of_a_cacheable_page_is_not_stored(): void
    {
        $this->get('/_error/404')->assertNotFound()->assertHeaderMissing('X-Cosmos-Cache');
        $this->get('/_error/404')->assertNotFound()->assertHeaderMissing('X-Cosmos-Cache');
    }

    public function test_admin_pages_have_no_menu_and_fit_the_visitor(): void
    {
        $this->get('/admin/no-such-page')->assertNotFound()->assertSee('Go to dashboard')
            ->assertSee('--error-bg: #f6f5f2', false)->assertDontSee('shell__nav', false);
        $this->get('/admin/_error/403')->assertForbidden()->assertSee('Sign in');

        $this->actingAs($this->createAdmin(), 'admin');
        $this->get('/admin/_error/403')->assertForbidden()->assertDontSee('Sign in')->assertDontSee('shell__nav', false);
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        // Testbench ships its own errors/503 view, which would count as one of the application.
        $app['config']->set('view.paths', [__DIR__.'/no-views', ...array_slice((array) $app['config']->get('view.paths'), 1)]);
    }

    protected function defineRoutes($router): void
    {
        // As in a new Laravel application, a page that is cached would be marked before it fails.
        Route::middleware('web')->get('/_error/{status}', fn (int $status) => abort($status));
        Route::middleware('web')->get('/admin/_error/{status}', fn (int $status) => abort($status));
    }

    private function loseTheDatabase(): void
    {
        config(['database.connections.gone' => ['driver' => 'sqlite', 'database' => '/nonexistent/cosmos.sqlite'], 'database.default' => 'gone']);
        $this->app->make(ScopeConfig::class)->forget();
        $this->app->forgetScopedInstances();
    }

    /** @param array<string, string> $files */
    private function theme(string $area, string $code, string $parent, array $files): void
    {
        $path = "{$this->sandbox}/themes/{$area}/{$code}";
        $files['theme.json'] = (string) json_encode(['title' => $code, 'parent' => $parent]);
        foreach ($files as $file => $content) {
            $this->app['files']->ensureDirectoryExists(dirname("{$path}/{$file}"));
            file_put_contents("{$path}/{$file}", $content);
        }
        config(['cosmos.themes_path' => $this->sandbox.'/themes']);
        $this->app->forgetInstance(ThemeRegistry::class);
        $this->app->forgetScopedInstances();
    }
}
