<section class="form-panel">
    <h2 class="form-panel__head">{{ __('Confirm with your password') }}</h2>
    <div class="form-panel__body">
        <div class="form-row">
            <label for="current_password" class="required">{{ __('Your password') }}</label>
            <div class="form-row__control">
                <input
                    class="input @error('current_password') is-invalid @enderror"
                    id="current_password"
                    type="password"
                    name="current_password"
                    autocomplete="current-password"
                    required
                />
                @error('current_password')
                    <span class="field__error">{{ $message }}</span>
                @enderror
            </div>
        </div>
    </div>
</section>
