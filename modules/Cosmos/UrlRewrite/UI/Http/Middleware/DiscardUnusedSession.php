<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\UI\Http\Middleware;

use Closure;
use Cosmos\Framework\Session\UnusedSession;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A visitor without a session who gets "not found" or a redirect leaves nothing to remember,
 * so no session is stored for every address a bot tries.
 */
final readonly class DiscardUnusedSession
{
    public function __construct(private UnusedSession $session) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->getStatusCode() === 404 || $response->isRedirection()) {
            $this->session->discard($request, (string) $response->getContent());
        }

        return $response;
    }
}
