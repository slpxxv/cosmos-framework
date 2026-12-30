<div class="login">
    <form class="login__form" method="post" action="{{ route('admin.password.email') }}" novalidate>
        @csrf
        <h1 class="login__title">{{ __('Forgot password') }}</h1>
        @if (session('status'))
            <div class="message message--success" role="status">
                <span class="message__text">{{ session('status') }}</span>
            </div>
        @endif
        <label class="field">
            <span class="field__label">{{ __('Email') }}</span>
            <input
                class="input @error('email') is-invalid @enderror"
                type="email"
                name="email"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                autocomplete="username"
                required
                autofocus
            />
        </label>
        @error('email')
            <span class="field__error" id="email-error" role="alert">{{ $message }}</span>
        @enderror
        <div class="login__row">
            <a href="{{ route('admin.login') }}">{{ __('Back to sign in') }}</a>
            <button type="submit" class="btn btn--primary">{{ __('Send the link') }}</button>
        </div>
    </form>
</div>
