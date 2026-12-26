<?php

declare(strict_types=1);

namespace Tests;

use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleState;
use Cosmos\Framework\Testing\TestCase as FrameworkTestCase;
use Tests\Concerns\CreatesAdmins;

abstract class TestCase extends FrameworkTestCase
{
    use CreatesAdmins;

    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);
        $app['config']->set('cosmos.modules_path', __DIR__.'/Fixtures/app');
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        if (env('DB_CONNECTION') === 'pgsql') {
            $app['config']->set('database.default', 'pgsql');
        }
    }

    /** Replaces the application modules with those in tests/Fixtures/{$set}. */
    protected function useFixtureModules(string $set): void
    {
        $this->app->instance(ModuleRegistry::class, new ModuleRegistry(
            [dirname(__DIR__).'/modules', __DIR__.'/Fixtures/'.$set],
            new ModuleState('/nonexistent'),
        ));
    }
}
