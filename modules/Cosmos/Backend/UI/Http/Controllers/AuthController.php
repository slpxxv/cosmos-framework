<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Http\Controllers;

use Cosmos\Framework\View\Result\Page;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AuthController
{
    private const int MAX_ATTEMPTS = 5;

    private const int MAX_IP_ATTEMPTS = 20;

    public function show(): Page|RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        return Page::make('admin_auth_login')->title(__('Sign in'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $key = 'admin-login:'.Str::lower($credentials['email']).'|'.$request->ip();
        $ipKey = 'admin-login-ip:'.$request->ip();
        foreach ([[$key, self::MAX_ATTEMPTS], [$ipKey, self::MAX_IP_ATTEMPTS]] as [$limiter, $max]) {
            if (RateLimiter::tooManyAttempts($limiter, $max)) {
                throw ValidationException::withMessages([
                    'email' => __('Too many attempts. Try again in :seconds seconds.', ['seconds' => RateLimiter::availableIn($limiter)]),
                ]);
            }
        }

        $credentials['is_active'] = true;
        $credentials['email'] = Str::lower($credentials['email']);
        if (! Auth::guard('admin')->attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            RateLimiter::hit($ipKey, 60);

            throw ValidationException::withMessages(['email' => __('The email or password is incorrect.')]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
