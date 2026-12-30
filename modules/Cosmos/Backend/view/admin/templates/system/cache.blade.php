<form class="grid" method="post" action="{{ route('admin.cache.mass') }}">
    @csrf
    <div class="grid__toolbar">
        <select class="select select--small grid__mass" name="action" aria-label="{{ __('Action') }}">
            <option value="refresh">{{ __('Refresh') }}</option>
            <option value="enable">{{ __('Enable') }}</option>
            <option value="disable">{{ __('Disable') }}</option>
        </select>
        <button type="submit" class="btn btn--small">{{ __('Apply to selected') }}</button>
        @error('types')
            <span class="field__error">{{ $message }}</span>
        @enderror
    </div>
    <div class="grid__scroll">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 1%">
                        <input
                            type="checkbox"
                            class="check"
                            data-check-all="types[]"
                            aria-label="{{ __('Select all') }}"
                        />
                    </th>
                    <th>{{ __('Cache type') }}</th>
                    <th>{{ __('Description') }}</th>
                    <th>{{ __('Code') }}</th>
                    <th class="table__th--right">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($block->getTypes() as $type)
                    <tr>
                        <td>
                            <input
                                type="checkbox"
                                name="types[]"
                                value="{{ $type->code }}"
                                aria-label="{{ __($type->label) }}"
                                @checked($block->isInvalidated($type->code))
                            />
                        </td>
                        <td><strong>{{ __($type->label) }}</strong></td>
                        <td class="muted">{{ __($type->description) }}</td>
                        <td><code>{{ $type->code }}</code></td>
                        <td class="table__td--right">
                            @if ($block->isInvalidated($type->code))
                                <span class="badge badge--danger">{{ __('Invalidated') }}</span>
                            @elseif ($block->isEnabled($type->code))
                                <span class="badge badge--ok">{{ __('Enabled') }}</span>
                            @else
                                <span class="badge badge--off">{{ __('Disabled') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</form>
<p class="note">
    {{ __('These are Cosmos cache types. Laravel caches (routes, config, views) are managed with') }}
    <code>php artisan optimize:clear</code>.
</p>
