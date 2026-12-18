<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\Tests;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleState;
use Cosmos\UrlRewrite\Application\Service\UrlRewriter;
use Cosmos\UrlRewrite\Domain\Exception\InvalidUrlRewrite;
use Cosmos\User\Application\Service\AdminUserData;
use Cosmos\User\Application\Service\SaveAdminUser;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class UrlRewriteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $root = dirname(__DIR__, 4);
        require_once $root.'/tests/Fixtures/url/Acme/Notes/NoteHandler.php';
        $this->app->instance(ModuleRegistry::class, new ModuleRegistry(
            [$root.'/modules', $root.'/tests/Fixtures/url'],
            new ModuleState('/nonexistent'),
        ));
    }

    public function test_entity_is_shown_under_its_path_and_old_paths_redirect(): void
    {
        $rewriter = $this->app->make(UrlRewriter::class);
        $rewriter->assign('note', 7, '/About-Us/');

        $this->get('/about-us')->assertOk()->assertSee('note 7')->assertHeader('X-Cosmos-Cache', 'MISS');
        $this->get('/about-us')->assertHeader('X-Cosmos-Cache', 'HIT');

        $rewriter->assign('note', 7, 'company');
        $this->get('/about-us?ref=x')->assertRedirect('http://localhost/company?ref=x')->assertStatus(301);
        $this->get('/company')->assertOk()->assertSee('note 7');

        $rewriter->assign('note', 7, 'team');
        $this->get('/about-us')->assertRedirect('http://localhost/team');
        $this->assertSame('/team', $rewriter->url('note', 7));

        $rewriter->assign('note', 7, 'company');
        $this->get('/company')->assertOk();
        $this->get('/team')->assertRedirect('http://localhost/company');

        $rewriter->remove('note', 7);
        $this->get('/company')->assertNotFound();
        $this->get('/about-us')->assertNotFound();
    }

    public function test_tags_drop_only_the_pages_that_carry_them(): void
    {
        $rewriter = $this->app->make(UrlRewriter::class);
        $rewriter->assign('note', 1, 'one');
        $rewriter->assign('note', 2, 'two');
        $this->get('/one');
        $this->get('/two');

        $this->app->make(CacheManager::class)->flushTags('note:1');

        $this->get('/one')->assertHeader('X-Cosmos-Cache', 'MISS');
        $this->get('/two')->assertHeader('X-Cosmos-Cache', 'HIT');
    }

    public function test_paths_cannot_collide(): void
    {
        $rewriter = $this->app->make(UrlRewriter::class);
        $rewriter->assign('note', 1, 'taken');

        foreach (['taken', 'admin/users', 'admin/login', '../etc'] as $path) {
            try {
                $rewriter->assign('note', 2, $path);
                $this->fail("{$path} was accepted");
            } catch (InvalidUrlRewrite) {
                $this->addToAssertionCount(1);
            }
        }
        $this->assertSame('taken-2', $rewriter->freePath('taken'));
    }

    public function test_admin_manages_redirects(): void
    {
        $user = $this->app->make(SaveAdminUser::class)->handle(new AdminUserData(null, 'Root', 'root@example.com', 1, true, 'password123'));
        $this->actingAs(AdminUserRecord::findOrFail($user->id), 'admin');

        $this->get('/admin/url-rewrites/create')->assertOk()->assertSee('Redirect to');
        $this->post('/admin/url-rewrites', ['path' => 'old', 'redirect_to' => 'https://example.com/new', 'status' => 302])->assertRedirect();
        $this->get('/admin/url-rewrites')->assertOk()->assertSee('https://example.com/new');
        $this->get('/old')->assertStatus(302)->assertRedirect('https://example.com/new');
        $this->delete('/admin/url-rewrites/1')->assertRedirect();
        $this->assertDatabaseCount('url_rewrites', 0);
    }
}
