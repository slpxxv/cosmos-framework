<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cosmos\Config\Application\Service\SaveSettings;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleState;
use Cosmos\Framework\PageCache\VaryCookie;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class PageCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_page_is_stored_once_and_holds_no_session_data(): void
    {
        $this->get('/')->assertOk()->assertHeader('X-Cosmos-Cache', 'MISS')->assertDontSee('csrf-token');

        $hit = $this->get('/')->assertHeader('X-Cosmos-Cache', 'HIT');
        $this->assertSame([], $hit->headers->getCookies());
    }

    public function test_settings_change_flushes_pages(): void
    {
        $this->get('/');
        $this->app->make(SaveSettings::class)->handle('design', ['theme/frontend' => 'Cosmos/blank']);
        $this->app->forgetScopedInstances();

        $this->get('/')->assertHeader('X-Cosmos-Cache', 'MISS')->assertDontSee('orbit.css', false);
    }

    public function test_each_segment_has_its_own_copy_and_forged_cookies_are_ignored(): void
    {
        $this->get('/');

        $cookie = (string) $this->get('/_private', ['X-Wholesale' => '1'])->getCookie(VaryCookie::NAME, false)?->getValue();
        $this->assertSame(['wholesale' => '1'], (new VaryCookie((string) config('app.key')))->decode($cookie));

        $this->withUnencryptedCookie(VaryCookie::NAME, $cookie)->get('/', ['X-Wholesale' => '1'])->assertHeader('X-Cosmos-Cache', 'MISS');

        $forged = (new VaryCookie('another-key'))->encode(['wholesale' => '1'], time() + 60);
        $this->withUnencryptedCookie(VaryCookie::NAME, $forged)->get('/')->assertHeader('X-Cosmos-Cache', 'HIT');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $root = dirname(__DIR__, 2);
        require_once $root.'/tests/Fixtures/segment/Acme/Wholesale/HeaderSegment.php';
        $this->app->instance(ModuleRegistry::class, new ModuleRegistry(
            [$root.'/modules', $root.'/tests/Fixtures/segment'],
            new ModuleState('/nonexistent'),
        ));
    }

    protected function defineRoutes($router): void
    {
        Route::middleware('web')->get('/_private', fn () => 'private');
    }
}
