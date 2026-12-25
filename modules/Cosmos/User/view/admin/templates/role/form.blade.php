@php($role = $block->pageData('role'))
<form
    id="role-form"
    method="post"
    action="{{ $role ? route('admin.roles.update', $role) : route('admin.roles.store') }}"
    novalidate
    data-unsaved-guard
>
    @csrf
    @if ($role) @method('PUT') @endif

    <section class="form-panel">
        <h2 class="form-panel__head">{{ __('Role') }}</h2>
        <div class="form-panel__body">
            <div class="form-row">
                <label for="name" class="required">{{ __('Name') }}</label>
                <div class="form-row__control">
                    <input
                        class="input @error('name') is-invalid @enderror"
                        id="name"
                        name="name"
                        value="{{ old('name', $role?->name) }}"
                        required
                    />
                    @error('name')
                        <span class="field__error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
            <div class="form-row">
                <label for="access">{{ __('Access') }}</label>
                <div class="form-row__control">
                    <select class="select" id="access" name="access">
                        <option
                            value="custom"
                            @selected(old('access', $role?->all_resources ? 'all' : 'custom') === 'custom')
                        >
                            {{ __('Selected resources') }}
                        </option>
                        <option
                            value="all"
                            @selected(old('access', $role?->all_resources ? 'all' : 'custom') === 'all')
                        >
                            {{ __('All resources') }}
                        </option>
                    </select>
                    <span class="field__comment">{{ __('"All resources" also covers resources added by modules installed later.') }}</span>
                </div>
            </div>
            <div class="form-row" data-depends='{"access": ["custom"]}'>
                <span class="form-row__label">{{ __('Resources') }}</span>
                <div class="form-row__control">
                    @child('tree')
                </div>
            </div>
        </div>
    </section>

    @child('verify')
</form>
