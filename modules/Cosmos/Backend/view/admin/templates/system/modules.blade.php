<div class="grid">
    <div class="grid__toolbar">
        <span class="grid__count">{{ trans_choice('{1} 1 module|[2,*] :count modules', count($block->getModules()), ['count' => count($block->getModules())]) }}</span>
    </div>
    <div class="grid__scroll">
        <table class="table">
            <thead>
                <tr>
                    <th class="table__th--right">{{ __('Order') }}</th>
                    <th>{{ __('Module') }}</th>
                    <th>{{ __('Version') }}</th>
                    <th>{{ __('Loaded after') }}</th>
                    <th>{{ __('Path') }}</th>
                    <th class="table__th--right">{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($block->getModules() as $module)
                    @php($position = $block->position($module->name))
                    <tr>
                        <td class="table__td--right"><code>{{ $position ?? '—' }}</code></td>
                        <td>
                            <strong>{{ $module->name }}</strong>
                            @if ($module->description)
                                <br
                                /><span class="muted">{{ $module->description }}</span>
                            @endif
                        </td>
                        <td><code>{{ $module->version }}</code></td>
                        {{-- prettier-ignore --}}
                        <td>@forelse ($module->sequence as $dependency)<code>{{ $dependency }}</code>@if (! $loop->last), @endif @empty <span class="muted">—</span> @endforelse</td>
                        <td><code class="muted">{{ $block->relativePath($module) }}</code></td>
                        <td class="table__td--right">
                            <span class="badge {{ $position ? 'badge--ok' : 'badge--off' }}">{{ $position ? __('Enabled') : __('Disabled') }}</span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<p class="note">
    {{ __('Modules are enabled and disabled from the command line:') }}
    <code>php artisan cosmos:module:enable Vendor_Module</code>
</p>
