<?php

declare(strict_types=1);

namespace Cosmos\Backend\Infrastructure\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateAdmin
{
    public const string PASSWORD_HASH = 'admin_password_hash';

    public function handle(Request $request, Closure $next): Response
    {
        $guard = auth()->guard('admin');
        $user = $guard->user();

        if ($user === null || ! $user->getAttribute('is_active')) {
            if ($user !== null) {
                $guard->logout();
            }

            return $request->expectsJson()
                ? response()->json(['message' => __('Unauthenticated.')], 401)
                : redirect()->guest(route('admin.login'));
        }

        $hash = $request->session()->get(self::PASSWORD_HASH);
        if ($hash === null) {
            $request->session()->put(self::PASSWORD_HASH, $user->getAuthPassword());
        } elseif (! hash_equals($hash, $user->getAuthPassword())) {
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();

            return $request->expectsJson()
                ? response()->json(['message' => __('Unauthenticated.')], 401)
                : redirect()->guest(route('admin.login'));
        }

        auth()->shouldUse('admin');
        if ($locale = $user->getAttribute('locale')) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
