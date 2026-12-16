<?php

declare(strict_types=1);

namespace Cosmos\User\Infrastructure\Provider;

use Cosmos\Backend\Infrastructure\Http\AuthenticateAdmin;
use Cosmos\User\Infrastructure\Http\AuthorizeAcl;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Illuminate\Auth\Events\Login;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class UserServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $config = $this->app['config'];
        $config->set('auth.guards.admin', ['driver' => 'session', 'provider' => 'admin_users']);
        $config->set('auth.providers.admin_users', ['driver' => 'eloquent', 'model' => AdminUserRecord::class]);
        $config->set('auth.passwords.admin_users', ['provider' => 'admin_users', 'table' => 'admin_password_resets', 'expire' => 60, 'throttle' => 60]);
    }

    public function boot(Router $router): void
    {
        $router->aliasMiddleware('acl', AuthorizeAcl::class);

        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'admin' && $event->user instanceof AdminUserRecord) {
                $event->user->forceFill(['last_login_at' => now()])->saveQuietly();
                if (request()->hasSession()) {
                    request()->session()->put(AuthenticateAdmin::PASSWORD_HASH, $event->user->getAuthPassword());
                }
            }
        });
    }
}
