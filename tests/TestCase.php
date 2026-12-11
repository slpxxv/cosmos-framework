<?php

namespace Tests;

use Cosmos\Framework\FrameworkServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function resolveApplicationConfiguration($app): void
    {
        parent::resolveApplicationConfiguration($app);
        $app['config']->set('cosmos.modules_path', __DIR__.'/Fixtures/app');
    }

    protected function getPackageProviders($app): array
    {
        return [FrameworkServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'auth.defaults.guard' => 'admin',
            'database.default' => 'testing',
        ]);
    }
}
