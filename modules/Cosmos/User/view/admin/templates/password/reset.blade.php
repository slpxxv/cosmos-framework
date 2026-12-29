<div class="login">
    <form class="login__form" method="post" action="{{ route('admin.password.update') }}" novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $block->pageData('token') }}" />
        <h1 class="login__title">{{ __('Set a new password') }}</h1>
        <label class="field">
            <span class="field__label">{{ __('Email') }}</span>
            <input
                class="input @error('email') is-invalid @enderror"
                type="email"
                name="email"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                value="{{ old('email', $block->pageData('email')) }}"
                autocomplete="username"
                required
            />
        </label>
        @error('email')
            <span class="field__error" id="email-error" role="alert">{{ $message }}</span>
        @enderror
        <label class="field">
            <span class="field__label">{{ __('New password') }}</span>
            <input
                class="input @error('password') is-invalid @enderror"
                type="password"
                name="password"
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                autocomplete="new-password"
                required
            />
        </label>
        @error('password')
            <span class="field__error" id="password-error" role="alert">{{ $message }}</span>
        @enderror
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
