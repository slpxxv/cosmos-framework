<div class="login">
    <form class="login__form" method="post" action="{{ route('admin.password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $block->pageData('token') }}" />
        <h1 class="login__title">{{ __('Set a new password') }}</h1>
        @if ($errors->any())
            <div class="message message--error" role="alert">
                <span class="message__text">{{ $errors->first() }}</span>
            </div>
        @endif
        <label class="field">
            <span class="field__label">{{ __('Email') }}</span>
            <input
                class="input"
                type="email"
                name="email"
                value="{{ old('email', $block->pageData('email')) }}"
                autocomplete="username"
                required
            />
        </label>
        <label class="field">
            <span class="field__label">{{ __('New password') }}</span>
            <input class="input" type="password" name="password" autocomplete="new-password" required />
        </label>
        <label class="field">
            <span class="field__label">{{ __('Repeat the password') }}</span>
            <input class="input" type="password" name="password_confirmation" autocomplete="new-password" required />
        </label>
        <div class="login__row">
            <a href="{{ route('admin.login') }}">{{ __('Back to sign in') }}</a>
            <button type="submit" class="btn btn--primary">{{ __('Save') }}</button>
        </div>
    </form>
</div>
