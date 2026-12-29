<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\UI\Http\Middleware;

use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Session\NullSessionHandler;
use Illuminate\Session\Store;
use Symfony\Component\HttpFoundation\Response;

/**
 * A visitor without a session who gets "not found" or a redirect leaves nothing to remember,
 * so no session is stored for every address a bot tries.
 */
final readonly class DiscardUnusedSession
{
    public function __construct(private Application $app) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($this->unused($request, $response)) {
            /** @var Store $session */
            $session = $request->session();
            $handler = $session->getHandler();
            $session->setHandler(new NullSessionHandler);
            $this->app->terminating(fn () => $session->setHandler($handler));
        }

        return $response;
    }

    private function unused(Request $request, Response $response): bool
    {
        if (! $request->hasSession() || $request->cookies->has((string) config('session.cookie'))) {
            return false;
        }
        if ($response->getStatusCode() !== 404 && ! $response->isRedirection()) {
            return false;
        }

        $session = $request->session();
        $data = array_diff_key($session->all(), array_flip(['_token', '_previous', '_flash']));
        $token = $session->token();

        return $data === []
            && array_filter((array) $session->get('_flash', [])) === []
            // A form on the page needs the session that holds its token.
            && ($token === null || ! str_contains((string) $response->getContent(), $token));
    }
}
