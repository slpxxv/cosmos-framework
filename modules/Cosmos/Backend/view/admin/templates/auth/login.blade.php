<div class="login">
    <div class="login__brand">
        <span class="workspace__mark" aria-hidden="true">
            <svg viewBox="0 0 32 32" width="18" height="18">
                <circle cx="16" cy="16" r="6" fill="currentColor" />
                <ellipse cx="16" cy="16" rx="14" ry="5.5" fill="none" stroke="currentColor" stroke-width="2" transform="rotate(-28 16 16)" />
            </svg>
        </span>
        <div>
            <span class="login__site">{{ $site_name }}</span>
            <span class="login__area">{{ __('Administration') }}</span>
        </div>
    </div>

    <form class="login__form" method="post" action="{{ route('admin.login.submit') }}" novalidate>
        @csrf
        <h1 class="login__title">{{ __('Sign in') }}</h1>

        <label class="field">
            <span class="field__label">{{ __('Email') }}</span>
            <input
                class="input @error('email') is-invalid @enderror"
                type="email"
                name="email"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                value="{{ old('email') }}"
                autocomplete="username"
                required
                autofocus
            />
        </label>
        @error('email')
            <span class="field__error" id="email-error" role="alert">{{ $message }}</span>
        @enderror
        <label class="field">
            <span class="field__label">{{ __('Password') }}</span>
            <input
                class="input @error('password') is-invalid @enderror"
                type="password"
                name="password"
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                autocomplete="current-password"
                required
            />
        </label>
        @error('password')
            <span class="field__error" id="password-error" role="alert">{{ $message }}</span>
        @enderror
        <div class="login__row">
            <label class="check"><input type="checkbox" name="remember" value="1" /> <span>{{ __('Keep me signed in') }}</span></label>
            <button type="submit" class="btn btn--primary">{{ __('Sign in') }}</button>
        </div>
    </form>
    @child('links')
    <p class="login__foot">{{ app()->environment() }}</p>
</div>
