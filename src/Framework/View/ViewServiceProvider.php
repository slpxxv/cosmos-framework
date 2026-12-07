<?php

declare(strict_types=1);

namespace Cosmos\Framework\View;

use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Framework\View\Asset\AssetRepository;
use Cosmos\Framework\View\Http\SetArea;
use Cosmos\Framework\View\Http\StaticFileController;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Theme\ConfigThemeSelector;
use Cosmos\Framework\View\Theme\ThemeRegistry;
use Cosmos\Framework\View\Theme\ThemeSelector;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class ViewServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ThemeRegistry::class, fn ($app) => new ThemeRegistry([
            dirname(__DIR__, 3).'/themes',
            $app['config']['cosmos.themes_path'],
        ]));
        $this->app->singleton(ThemeSelector::class, ConfigThemeSelector::class);
        $this->app->scoped(DesignContext::class);
        $this->app->scoped(FileResolver::class);
        $this->app->scoped(AssetRepository::class, fn ($app) => new AssetRepository(
            $app->make(DesignContext::class),
            $app['config']['cosmos.static_path'],
            rtrim((string) $app['config']['cosmos.static_url'], '/') ?: '/static',
        ));
        $this->app->bind(Layout::class);
        $this->app->bind(PageRenderer::class, fn ($app) => new PageRenderer(
            $app,
            $app->make(FileResolver::class),
            $app->make(TemplateEngine::class),
            $app->make(ScopeConfig::class),
            (string) $app['config']->get('cosmos.root_template', 'Cosmos_Theme::root'),
        ));
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('area', SetArea::class);
        $router->pushMiddlewareToGroup('admin', SetArea::class.':admin');

        if (! $this->app->routesAreCached()) {
            Route::get('static/{area}/{vendor}/{theme}/{path}', StaticFileController::class)
                ->where('path', '.+')
                ->name('cosmos.static');
        }

        Blade::directive('child', fn (string $alias) => "<?php echo \$block->getChildHtml({$alias}); ?>");
        Blade::directive('asset', fn (string $id) => '<?php echo e(app(\\'.AssetRepository::class."::class)->url({$id})); ?>");
    }
}
