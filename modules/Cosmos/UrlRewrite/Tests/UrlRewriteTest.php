<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\Tests;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\UrlRewrite\Application\Service\UrlRewriter;
use Cosmos\UrlRewrite\Domain\Exception\InvalidUrlRewrite;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class UrlRewriteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->useFixtureModules('url');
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
        $this->signInAdmin();

        $this->get('/admin/url-rewrites/create')->assertOk()->assertSee('Redirect to');
        $this->post('/admin/url-rewrites', ['path' => 'old', 'redirect_to' => 'https://example.com/new', 'status' => 302])->assertRedirect();
        $this->get('/admin/url-rewrites')->assertOk()->assertSee('https://example.com/new');
        $this->get('/old')->assertStatus(302)->assertRedirect('https://example.com/new');
        $this->delete('/admin/url-rewrites/'.DB::table('url_rewrites')->value('id'))->assertRedirect();
        $this->assertDatabaseCount('url_rewrites', 0);
    }

    public function test_visitors_without_a_session_leave_none_behind_on_missing_addresses(): void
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
        $this->app->make(UrlRewriter::class)->redirect('old-address', 'new-address');

        $this->get('/no-such-page')->assertNotFound();
        $this->get('/old-address')->assertRedirect('/new-address');
        $this->assertSame(0, DB::table('sessions')->count());

        $this->withCookie((string) config('session.cookie'), str_repeat('a', 40))->get('/no-such-page')->assertNotFound();
        $this->assertSame(1, DB::table('sessions')->count());
    }
}
