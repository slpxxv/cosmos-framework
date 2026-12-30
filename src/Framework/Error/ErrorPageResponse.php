<?php

declare(strict_types=1);

namespace Cosmos\Framework\Error;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Completes a response made by ErrorPage: keeps it out of search engines and, for a visit
 * inside the React storefront, sends it as an Inertia page instead of an HTML document.
 * The outermost middleware, so maintenance mode passes through it too.
 */
final class ErrorPageResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $page = $request->attributes->get(ErrorPage::ATTRIBUTE);
        if ($page === null || $response->getStatusCode() !== $page['status']) {
            return $response;
        }
        $response->headers->set('X-Robots-Tag', ErrorPage::ROBOTS);

        if (config('cosmos.frontend.renderer') === 'react' && $request->headers->has('X-Inertia')) {
            // Built by hand: the shared props of the application may need what has just failed.
            $response->setContent((string) json_encode([
                'component' => 'Page',
                'props' => [
                    'errors' => (object) [],
                    'tree' => ['type' => 'html', 'name' => 'error', 'alias' => 'error', 'html' => $page['content']],
                    'head' => [
                        'title' => $page['title'],
                        'canonical' => null,
                        'meta' => ['robots' => ErrorPage::ROBOTS],
                        'css' => [],
                        'bodyClass' => 'cosmos-error',
                    ],
                ],
                'url' => $request->getRequestUri(),
                'version' => Inertia::getVersion(),
            ]));
            $response->headers->set('Content-Type', 'application/json');
            $response->headers->set('X-Inertia', 'true');
            $response->setVary('X-Inertia', false);
        }

        return $response;
    }
}
