<?php

declare(strict_types=1);

namespace Tests\Feature;

use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Framework\Config\StaticScopeConfig;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleState;
use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\DesignContext;
use Cosmos\Framework\View\Exception\FileNotFound;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\Result\Page;
use Cosmos\Framework\View\Theme\ThemeRegistry;
use Cosmos\Framework\View\Theme\ThemeSelector;
use Tests\TestCase;

final class ViewSystemTest extends TestCase
{
    private ?string $theme = null;

    protected function setUp(): void
    {
        parent::setUp();

        $fixtures = dirname(__DIR__).'/Fixtures/view';
        config(['cosmos.root_template' => 'Acme_Ui::root']);

        $this->app->instance(ModuleRegistry::class, new ModuleRegistry($fixtures.'/modules', new ModuleState('/nonexistent')));
        $this->app->instance(ThemeRegistry::class, new ThemeRegistry($fixtures.'/themes'));
        $this->app->instance(ScopeConfig::class, $this->app->make(StaticScopeConfig::class));
        $this->app->instance(ThemeSelector::class, new readonly class($this) implements ThemeSelector
        {
            public function __construct(private ViewSystemTest $test) {}

            public function select(Area $area): ?string
            {
                return $this->test->selectedTheme();
            }
        });
        $this->app->forgetScopedInstances();
    }

    public function selectedTheme(): ?string
    {
        return $this->theme;
    }

    public function test_page_renders_from_module_layouts(): void
    {
        $this->theme = 'Acme/parent';
        $html = Page::make('acme_index')->with('who', 'Ada')->render();

        $this->assertStringContainsString('<title>Default title</title>', $html);
        $this->assertStringContainsString('parent-logo', $html, 'parent theme overrides the module template');
        $this->assertMatchesRegularExpression('#<main class="content">\[first\]<p>\s*Hello x3 x\s+EXTRA\s+Ada\s*</p>\s*\[shared\]</main>#', $html);
        $this->assertStringNotContainsString('[removed]', $html);
        $this->assertStringContainsString('page-layout-simple acme-index', $html);
    }

    public function test_child_theme_inherits_and_extends_layout(): void
    {
        $this->theme = 'Acme/child';
        $html = Page::make('acme_index')->title('Custom')->render();

        $this->assertStringContainsString('<title>Custom</title>', $html);
        $this->assertStringContainsString('parent-logo', $html, 'template inherited from the parent theme');
        $this->assertMatchesRegularExpression('#<header>.*parent-logo.*\[first\]</header>#s', $html, 'element moved by child theme');
        $this->assertStringContainsString('Hi x3', $html, 'argument overridden by child theme');
    }

    public function test_static_files_resolve_through_fallback(): void
    {
        $this->theme = 'Acme/child';
        $files = $this->app->make(FileResolver::class);

        $this->assertStringEndsWith('modules/Acme/Ui/view/frontend/web/css/site.css', $files->staticFile('Acme_Ui::css/site.css'));
        $this->assertStringEndsWith('themes/frontend/Acme/child/web/css/theme.css', $files->staticFile('css/theme.css'));

        $this->get('/static/frontend/Acme/child/Acme_Ui/css/site.css')->assertOk()->assertHeader('Content-Type', 'text/css; charset=utf-8');
        $this->get('/static/frontend/Acme/child/Acme_Ui/../../.env')->assertNotFound();
    }

    public function test_missing_template_lists_searched_paths(): void
    {
        $this->theme = 'Acme/child';
        $this->expectException(FileNotFound::class);
        $this->expectExceptionMessageMatches('#themes/frontend/Acme/parent/Acme_Ui/templates/nope.blade.php#');

        $this->app->make(FileResolver::class)->template('Acme_Ui::nope');
    }

    public function test_area_defaults_to_frontend(): void
    {
        $this->assertSame(Area::Frontend, $this->app->make(DesignContext::class)->area());
    }
}
