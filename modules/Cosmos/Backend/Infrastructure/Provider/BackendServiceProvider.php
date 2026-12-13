<?php

declare(strict_types=1);

namespace Cosmos\Backend\Infrastructure\Provider;

use Cosmos\Backend\Infrastructure\Http\AuthenticateAdmin;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

final class BackendServiceProvider extends ServiceProvider
{
    public function boot(Router $router): void
    {
        $router->pushMiddlewareToGroup('admin', AuthenticateAdmin::class);
    }
}
