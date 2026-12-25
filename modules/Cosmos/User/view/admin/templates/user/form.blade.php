@php($user = $block->pageData('user'))
<form
    id="user-form"
    method="post"
    action="{{ $user ? route('admin.users.update', $user) : route('admin.users.store') }}"
    novalidate
    data-unsaved-guard
>
    @csrf
    @if ($user) @method('PUT') @endif

    <section class="form-panel">
        <h2 class="form-panel__head">{{ __('Account') }}</h2>
        <div class="form-panel__body">
            <div class="form-row">
                <label for="name" class="required">{{ __('Name') }}</label>
                <div class="form-row__control">
                    <input
                        class="input @error('name') is-invalid @enderror"
                        id="name"
                        name="name"
                        value="{{ old('name', $user?->name) }}"
                        required
                    />
                    @error('name')
                        <span class="field__error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
            <div class="form-row">
                <label for="email" class="required">{{ __('Email') }}</label>
                <div class="form-row__control">
                    <input
                        class="input @error('email') is-invalid @enderror"
                        id="email"
                        type="email"
                        name="email"
                        value="{{ old('email', $user?->email) }}"
                        required
                        autocomplete="off"
                    />
                    @error('email')
                        <span class="field__error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
            <div class="form-row">
                <label for="role_id" class="required">{{ __('Role') }}</label>
                <div class="form-row__control">
                    <select class="select @error('role_id') is-invalid @enderror" id="role_id" name="role_id">
                        @foreach ($block->pageData('roles') as $id => $name)
                            <option
                                value="{{ $id }}"
                                @selected((string) old('role_id', $user?->role_id) === (string) $id)
                            >
                                {{ $name }}
                            </option>
                        @endforeach
                    </select>
                    @error('role_id')
                        <span class="field__error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
            <div class="form-row">
                <label for="locale">{{ __('Interface language') }}</label>
                <div class="form-row__control">
                    <select class="select" id="locale" name="locale">
                        <option value="">{{ __('Site default') }}</option>
                        @foreach ($block->pageData('locales') as $code => $label)
                            <option value="{{ $code }}" @selected(old('locale', $user?->locale) === $code)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="form-row">
                <span class="form-row__label">{{ __('Status') }}</span>
                <div class="form-row__control">
                    <input type="hidden" name="is_active" value="0" />
                    <label class="switch">
                        <input
                            type="checkbox"
                            name="is_active"
                            value="1"
                            @checked(old('is_active', $user?->is_active ?? true))
                        />
                        <span class="switch__track" aria-hidden="true"></span>
                        <span class="switch__text">{{ __('Can sign in') }}</span>
                    </label>
                </div>
            </div>
        </div>
    </section>

    <section class="form-panel">
        <h2 class="form-panel__head">{{ $user ? __('Change password') : __('Password') }}</h2>
        <div class="form-panel__body">
            <div class="form-row">
                <label for="password" @class(['required' => ! $user])>{{ __('New password') }}</label>
                <div class="form-row__control">
                    <input
                        class="input @error('password') is-invalid @enderror"
                        id="password"
                        type="password"
                        name="password"
                        autocomplete="new-password"
                    />
                    @error('password')
                        <span class="field__error">{{ $message }}</span>
                    @enderror
                    <span class="field__comment">{{ $user ? __('Leave empty to keep the current password.') : __('At least :min characters.', ['min' => $block->pageData('passwordMin')]) }}</span>
                </div>
            </div>
            <div class="form-row">
                <label for="password_confirmation">{{ __('Repeat password') }}</label>
                <div class="form-row__control">
                    <input
                        class="input"
                        id="password_confirmation"
                        type="password"
                        name="password_confirmation"
                        autocomplete="new-password"
                    />
                </div>
            </div>
        </div>
    </section>

    @child('verify')
</form>
