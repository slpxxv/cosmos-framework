<?php

declare(strict_types=1);

namespace Cosmos\Framework\Module;

use Composer\Autoload\ClassLoader;
use Illuminate\Contracts\Foundation\CachesRoutes;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class ModuleServiceProvider extends ServiceProvider
{
    public const string CACHE_FILE = 'cache/cosmos-modules.php';

    public function register(): void
    {
        $this->app->singleton(ModuleState::class, fn ($app) => new ModuleState($app['config']['cosmos.modules_state']));
        $this->app->singleton(ModuleRegistry::class, fn ($app) => new ModuleRegistry(
            array_values(array_unique(array_map(
                fn (string $path) => realpath($path) ?: $path,
                [dirname(__DIR__, 3).'/modules', $app['config']['cosmos.modules_path']],
            ))),
            $app->make(ModuleState::class),
            packagePaths: ComposerModules::paths(),
            // The console always reads the manifests, so an update is never hidden from migrate or route:cache.
            cacheFile: $app->runningInConsole() ? null : $app->bootstrapPath(self::CACHE_FILE),
        ));

        $registry = $this->app->make(ModuleRegistry::class);
        $this->registerAutoloading($registry);

        foreach ($this->enabledModules($registry) as $module) {
            $this->registerBindings($module);
            foreach ($module->providers as $provider) {
                $this->app->register($provider);
            }
        }
    }

    public function boot(ModuleRegistry $registry): void
    {
        foreach ($this->enabledModules($registry) as $module) {
            $this->bootModule($module);
        }
    }

    /** @return array<string, ModuleDefinition> */
    private function enabledModules(ModuleRegistry $registry): array
    {
        try {
            return $registry->enabled();
        } catch (ModuleException $e) {
            if (! $this->app->runningInConsole()) {
                throw $e;
            }
            fwrite(STDERR, "[cosmos] {$e->getMessage()} Modules are not loaded.\n");

            return [];
        }
    }

    private function registerAutoloading(ModuleRegistry $registry): void
    {
        $loader = array_values(ClassLoader::getRegisteredLoaders())[0] ?? null;
        if ($loader === null) {
            return;
        }

        foreach ($registry->all() as $module) {
            $loader->addPsr4($module->namespace.'\\', $module->path);
        }
    }

    private function registerBindings(ModuleDefinition $module): void
    {
        $file = $module->etcFile('di.php');
        if (! is_file($file)) {
            return;
        }

        $di = (array) require $file;
        foreach ($di['singletons'] ?? [] as $abstract => $concrete) {
            $this->app->singleton($abstract, $concrete);
        }
        foreach ($di['bindings'] ?? [] as $abstract => $concrete) {
            $this->app->bind($abstract, $concrete);
        }
    }

    private function bootModule(ModuleDefinition $module): void
    {
        $migrations = $module->path('Infrastructure/Database/Migrations');
        if (is_dir($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }

        $i18n = $module->path('i18n');
        if (is_dir($i18n)) {
            $this->loadTranslationsFrom($i18n, $module->name);
            $this->loadJsonTranslationsFrom($i18n);
        }

        $events = $module->etcFile('events.php');
        if (is_file($events)) {
            foreach ((array) require $events as $event => $listeners) {
                foreach ((array) $listeners as $listener) {
                    Event::listen($event, $listener);
                }
            }
        }

        $commands = $module->etcFile('commands.php');
        if ($this->app->runningInConsole() && is_file($commands)) {
            $this->commands((array) require $commands);
        }

        $this->loadModuleRoutes($module);
    }

    private function loadModuleRoutes(ModuleDefinition $module): void
    {
        if ($this->app instanceof CachesRoutes && $this->app->routesAreCached()) {
            return;
        }

        $web = $module->path('routes/web.php');
        if (is_file($web)) {
            Route::middleware('web')->group($web);
        }

        $admin = $module->path('routes/admin.php');
        if (is_file($admin)) {
            Route::middleware(['web', 'admin'])
                ->prefix(config('cosmos.admin_path'))
                ->as('admin.')
                ->group($admin);
        }

        $api = $module->path('routes/api.php');
        if (is_file($api)) {
            Route::middleware('api')->prefix('api')->as('api.')->group($api);
        }
    }
}
