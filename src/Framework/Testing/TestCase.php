<?php

declare(strict_types=1);

namespace Cosmos\Framework\Testing;

use Cosmos\Framework\FrameworkServiceProvider;
use Orchestra\Testbench\TestCase as Testbench;

abstract class TestCase extends Testbench
{
    protected function getPackageProviders($app): array
    {
        return [FrameworkServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set([
            'app.key' => 'base64:'.base64_encode(str_repeat('k', 32)),
            'database.default' => 'testing',
            'auth.defaults.guard' => 'admin',
            'inertia.ssr.enabled' => false,
        ]);
    }
}
