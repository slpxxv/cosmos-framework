<?php

declare(strict_types=1);

namespace Tests\Browser;

use Illuminate\Support\ServiceProvider;

/** Adds the fixture home page to the application that Playwright visits. */
final class BrowserServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Larastan boots the same application, but cannot load the classes of this module
        if ($this->app->runningInConsole()) {
            return;
        }

        config(['cosmos.modules_path' => dirname(__DIR__).'/Fixtures/app']);
    }
}
