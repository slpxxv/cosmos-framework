<?php

declare(strict_types=1);

namespace Cosmos\User\UI\Http\Controllers;

use Cosmos\Framework\View\Result\Page;
use Cosmos\User\Application\Service\AdminPasswordRecovery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

use function Illuminate\Support\defer;

final readonly class PasswordController
{
    public function request(): Page
    {
        return Page::make('admin_password_request')->title(__('Forgot password'));
    }

    public function email(Request $request, AdminPasswordRecovery $recovery): RedirectResponse
    {
        $email = $request->validate(['email' => ['required', 'email']])['email'];
        defer(fn () => $recovery->sendLink($email));

        return redirect()->route('admin.password.request')
            ->with('status', __('If an account exists for this address, we have sent a link to it.'));
    }

    public function edit(Request $request, string $token): Page
    {
        return Page::make('admin_password_reset')->title(__('Set a new password'))
            ->with(['token' => $token, 'email' => (string) $request->query('email', '')]);
    }

    public function update(Request $request, AdminPasswordRecovery $recovery): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ]);

        if (! $recovery->reset($data['email'], $data['token'], $data['password'])) {
            throw ValidationException::withMessages(['email' => __('This link is invalid or has expired. Request a new one.')]);
        }

        return redirect()->route('admin.password.request')->with('status', __('Your password was changed. You can sign in now.'));
    }
}
