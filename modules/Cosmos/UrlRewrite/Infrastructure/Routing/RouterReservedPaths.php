<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\Infrastructure\Routing;

use Cosmos\UrlRewrite\Domain\Repository\ReservedPaths;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final readonly class RouterReservedPaths implements ReservedPaths
{
    public function __construct(private Router $router) {}

    public function isReserved(string $path): bool
    {
        $admin = trim((string) config('cosmos.admin_path'), '/');
        if ($path === $admin || str_starts_with($path, $admin.'/') || is_file(public_path($path))) {
            return true;
        }

        try {
            $route = clone $this->router->getRoutes()->match(Request::create('/'.$path));
        } catch (HttpExceptionInterface $e) {
            return $e->getStatusCode() !== 404;
        }

        return ! $route->isFallback;
    }
}
