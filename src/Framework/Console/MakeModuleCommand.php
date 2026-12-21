<?php

declare(strict_types=1);

namespace Cosmos\Framework\Console;

use Cosmos\Framework\Module\ModuleRegistry;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

final class MakeModuleCommand extends Command
{
    protected $signature = 'cosmos:make:module
        {name : Vendor_Module, e.g. Acme_Blog}
        {--depends=* : Modules this one is loaded after}
        {--package= : Create a Composer package in this directory instead of modules/}';

    protected $description = 'Create a new module skeleton';

    public function handle(Filesystem $files, ModuleRegistry $registry): int
    {
        $name = (string) $this->argument('name');
        if (! preg_match('/^([A-Z][A-Za-z0-9]*)_([A-Z][A-Za-z0-9]*)$/', $name, $m)) {
            $this->error('Name must look like Vendor_Module (StudlyCase on both sides).');

            return self::FAILURE;
        }

        foreach ($this->option('depends') as $dependency) {
            if (! $registry->has($dependency)) {
                $this->error("Unknown dependency {$dependency}.");

                return self::FAILURE;
            }
        }

        [, $vendor, $module] = $m;
        $package = $this->option('package');
        $path = $package
            ? rtrim($package, '/').'/'.strtolower("{$vendor}-{$module}")
            : config('cosmos.modules_path')."/{$vendor}/{$module}";
        if ($files->exists($path)) {
            $this->error("{$path} already exists.");

            return self::FAILURE;
        }

        $namespace = "{$vendor}\\{$module}";

        foreach ([
            'Domain/Model', 'Domain/Repository', 'Domain/Event',
            'Application/Service',
            'Infrastructure/Persistence', 'Infrastructure/Database/Migrations',
            'UI/Http/Controllers', 'UI/Block',
            'etc', 'routes', 'Tests', 'view/frontend/layout', 'view/frontend/templates', 'view/admin/layout', 'view/admin/templates',
        ] as $dir) {
            $files->makeDirectory("{$path}/{$dir}", 0755, true);
            $files->put("{$path}/{$dir}/.gitkeep", '');
        }

        $files->put("{$path}/module.json", json_encode([
            'name' => $name,
            'version' => '1.0.0',
            'description' => '',
            'sequence' => array_values(array_unique([...$this->option('depends')])),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

        $files->put("{$path}/etc/di.php", <<<'PHP'
        <?php

        return [
            'singletons' => [],
            'bindings' => [],
        ];

        PHP);

        $this->scaffoldFrontendPage($files, $path, $name, $namespace, $module);

        if ($package) {
            $this->scaffoldPackage($files, $path, $vendor, $module);
        }

        $this->info("Module {$name} created in {$path}");

        return self::SUCCESS;
    }

    private function scaffoldPackage(Filesystem $files, string $path, string $vendor, string $module): void
    {
        $package = strtolower($vendor).'/'.strtolower($module);
        $route = strtolower($module);
        $files->put("{$path}/composer.json", json_encode([
            'name' => $package,
            'type' => 'cosmos-module',
            'require' => ['php' => '^8.4', 'slpxxv/cosmos-framework' => '^1.0'],
            'require-dev' => ['orchestra/testbench' => '^11.0', 'phpunit/phpunit' => '^12.5'],
            'autoload' => ['psr-4' => ["{$vendor}\\{$module}\\" => '']],
            'repositories' => [['type' => 'vcs', 'url' => 'https://github.com/slpxxv/cosmos-framework.git']],
            'scripts' => ['test' => 'phpunit'],
            'minimum-stability' => 'stable',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");

        $files->put("{$path}/phpunit.xml", <<<'XML'
        <?xml version="1.0" encoding="UTF-8"?>
        <phpunit bootstrap="vendor/autoload.php" colors="true">
            <testsuites>
                <testsuite name="Module">
                    <directory suffix="Test.php">Tests</directory>
                </testsuite>
            </testsuites>
        </phpunit>

        XML);
        $files->put("{$path}/.gitignore", "/vendor\ncomposer.lock\n.phpunit.result.cache\n");
        $files->put("{$path}/Tests/PageTest.php", <<<PHP
        <?php

        declare(strict_types=1);

        namespace {$vendor}\\{$module}\\Tests;

        use Cosmos\\Framework\\Testing\\TestCase;
        use Illuminate\\Foundation\\Testing\\RefreshDatabase;

        final class PageTest extends TestCase
        {
            use RefreshDatabase;

            public function test_page_renders(): void
            {
                \$this->get(route('{$route}.index'))->assertOk()->assertSee('{$module}');
            }
        }

        PHP);
    }

    private function scaffoldFrontendPage(Filesystem $files, string $path, string $name, string $namespace, string $module): void
    {
        $handle = strtolower($module);

        $files->put("{$path}/routes/web.php", <<<PHP
        <?php

        use {$namespace}\\UI\\Http\\Controllers\\IndexController;
        use Illuminate\\Support\\Facades\\Route;

        Route::get('/{$handle}', IndexController::class)->name('{$handle}.index');

        PHP);

        $files->put("{$path}/UI/Http/Controllers/IndexController.php", <<<PHP
        <?php

        declare(strict_types=1);

        namespace {$namespace}\\UI\\Http\\Controllers;

        use Cosmos\\Framework\\View\\Result\\Page;

        final class IndexController
        {
            public function __invoke(): Page
            {
                return Page::make('{$handle}_index_index')->title('{$module}');
            }
        }

        PHP);

        $layout = [
            'layout' => '1column',
            'into' => [
                'content' => [[
                    'block' => "{$handle}.index",
                    'template' => "{$name}::index",
                    'args' => ['heading' => $module],
                ]],
            ],
        ];
        $files->put(
            "{$path}/view/frontend/layout/{$handle}_index_index.json",
            json_encode($layout, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n",
        );

        $files->put("{$path}/view/frontend/templates/index.blade.php", <<<'BLADE'
        <section>
            <h1>{{ $heading }}</h1>
        </section>

        BLADE);
    }
}
