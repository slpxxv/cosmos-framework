<?php

declare(strict_types=1);

namespace Cosmos\Framework;

use Cosmos\Framework\Acl\AllowAll;
use Cosmos\Framework\Acl\Authorization;
use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Framework\Config\StaticScopeConfig;
use Cosmos\Framework\Error\ErrorPageResponse;
use Cosmos\Framework\Http\SecurityHeaders;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleServiceProvider;
use Cosmos\Framework\PageCache\CachePage;
use Cosmos\Framework\Schedule\ModuleSchedule;
use Cosmos\Framework\Segment\SegmentContext;
use Cosmos\Framework\View\ViewServiceProvider;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Exceptions\Handler;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Inertia\Middleware;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class FrameworkServiceProvider extends ServiceProvider
{
    /** @var list<class-string> */
    private const array COMMANDS = [
        Console\ModuleStatusCommand::class,
        Console\ModuleCacheCommand::class,
        Console\ModuleClearCommand::class,
        Console\ModuleEnableCommand::class,
        Console\ModuleDisableCommand::class,
        Console\MakeModuleCommand::class,
        Console\CacheStatusCommand::class,
        Console\CacheFlushCommand::class,
        Console\CacheToggleCommand::class,
        Console\CachePruneCommand::class,
        Console\StaticDeployCommand::class,
        Console\InstallCommand::class,
        Console\UpgradeCommand::class,
        Console\FrontendManifestCommand::class,
        Console\FrontendDependenciesCommand::class,
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/cosmos.php', 'cosmos');

        $this->app->make(Router::class)->middlewareGroup('admin', []);
        // Here, not in boot(): the error pages must be found when booting the application fails.
        $this->registerErrorViews();

        $this->app->singletonIf(ScopeConfig::class, StaticScopeConfig::class);
        $this->app->singletonIf(Authorization::class, AllowAll::class);
        $this->app->singletonIf(View\CanonicalUrl::class, View\NoCanonicalUrl::class);

        $this->app->scoped(SegmentContext::class);
        $this->app->scoped(PageCache\PageTags::class);
        $this->app->register(\Inertia\ServiceProvider::class);
        $this->app->register(ViewServiceProvider::class);
        $this->app->register(ModuleServiceProvider::class);

        $this->app->singleton(CacheManager::class, fn ($app) => new CacheManager(
            $app['cache']->store(),
            $app->make(ModuleRegistry::class),
            $app->storagePath('framework/cosmos-cache.json'),
        ));
    }

    public function boot(Kernel $kernel, Router $router): void
    {
        $this->loadViewsFrom(__DIR__.'/Frontend/views', 'cosmos');

        if (config('cosmos.frontend.renderer') === 'react') {
            $router->pushMiddlewareToGroup('web', Middleware::class);
        }
        $kernel->prependMiddleware(ErrorPageResponse::class);
        $kernel->pushMiddleware(SecurityHeaders::class);
        $kernel->pushMiddleware(CachePage::class);

        if (config('cosmos.frontend.renderer') === 'react') {
            $this->keepSubmittedForms();
        }

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $this->app->make(ModuleSchedule::class)->register($schedule);
            $this->scheduleCachePruning($schedule);
        });

        if ($this->app->runningInConsole()) {
            $this->commands(self::COMMANDS);
            $this->optimizes(optimize: 'cosmos:module:cache', clear: 'cosmos:module:clear', key: 'cosmos-modules');
        }
    }

    /**
     * An expired session or a rate limit after a form was sent leads back to the form with a message,
     * so that what was typed stays. An error page would replace it.
     */
    private function keepSubmittedForms(): void
    {
        $this->callAfterResolving(ExceptionHandler::class, function (ExceptionHandler $handler): void {
            if (! $handler instanceof Handler) {
                return;
            }
            $handler->renderable(function (HttpExceptionInterface $e, Request $request): ?RedirectResponse {
                $message = match ($e->getStatusCode()) {
                    419 => __('Your session expired. Send the form again.'),
                    429 => __('Too many requests. Wait a moment before trying again.'),
                    default => null,
                };
                if ($message === null || $request->isMethodSafe() || ! $request->headers->has('X-Inertia')) {
                    return null;
                }

                return back(303)->withErrors(['form' => $message]);
            });
        });
    }

    /** Laravel looks for errors/{status} in these paths; the views of the application come first. */
    private function registerErrorViews(): void
    {
        $config = $this->app->make('config');
        $paths = (array) $config->get('view.paths');
        if (! in_array(__DIR__.'/Error/views', $paths, true)) {
            $config->set('view.paths', [...$paths, __DIR__.'/Error/views']);
        }
    }

    private function scheduleCachePruning(Schedule $schedule): void
    {
        $cron = ((array) config('cosmos.schedule'))['cosmos_cache_prune'] ?? '17 3 * * *';
        if (is_string($cron)) {
            $schedule->command('cosmos:cache:prune')->name('cosmos_cache_prune')->cron($cron)->withoutOverlapping();
        }
    }
}
