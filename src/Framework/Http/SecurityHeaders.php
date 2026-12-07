<?php

declare(strict_types=1);

namespace Cosmos\Framework\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
        ];
        $csp = ["base-uri 'self'", "object-src 'none'"];

        $frame = config('cosmos.frame_options');
        if (is_string($frame) && $frame !== '') {
            $headers['X-Frame-Options'] = $frame;
            $csp[] = 'frame-ancestors '.($frame === 'DENY' ? "'none'" : "'self'");
        }
        $headers['Content-Security-Policy'] = implode('; ', $csp);

        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        $admin = trim((string) config('cosmos.admin_path'), '/');
        if ($request->is($admin, $admin.'/*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
