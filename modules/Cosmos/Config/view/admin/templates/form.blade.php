@php($section = $block->getSection())
<form
    id="config-form"
    class="settings"
    method="post"
    action="{{ $block->getAction() }}"
    novalidate
    data-unsaved-guard
    @if ($errors->any()) data-unsaved-pending @endif
>
    @csrf
    {{-- Makes Enter submit the form; the visible button is in the bar of unsaved changes --}}
    <button type="submit" hidden></button>
    @foreach ($section->groups as $group)
        <section
            class="card{{ $group->expanded ? '' : ' is-collapsed' }}"
            data-collapsible="config.{{ $section->id }}.{{ $group->id }}"
        >
            <h2 class="card__heading">
                <button type="button" class="card__head" data-collapsible-toggle>
                    <span class="card__title">{{ $group->label }}</span>
                    @if ($group->comment)
                        <span class="card__comment">{{ $group->comment }}</span>
                    @endif
                    <svg class="card__chevron" aria-hidden="true"><use href="#i-caret" /></svg>
                </button>
            </h2>
            <div class="card__body">
                @foreach ($group->fields as $field)
                    @php($id = $block->inputId($group, $field))
                    @php($default = $block->getDefault($field))
                    <div
                        class="setting"
                        @if ($field->depends) data-depends='@json($block->getDepends($group, $field))' @endif
                    >
                        <div class="setting__name">
                            <label class="setting__label" for="{{ $id }}">{{ $field->label }}</label>
                            <code class="setting__path">{{ $field->path }}</code>
                            @if ($default !== '')
                                <span class="setting__default">{{ __('default') }}: {{ $default }}</span>
                            @endif
                        </div>
                        <div class="setting__control">
                            {!! $block->renderField($group, $field) !!}
                            @error($block->errorKey($group, $field))
                                <span class="field__error">{{ $message }}</span>
                            @enderror
                            @if ($field->comment)
                                <span class="field__comment">{{ $field->comment }}</span>
                            @endif
                        </div>
                        <div class="setting__state">
                            <label class="chip" title="{{ __('Use the value provided by modules') }}">
                                <input
                                    type="checkbox"
                                    name="inherit[{{ $group->id }}][{{ $field->id }}]"
                                    value="1"
                                    data-inherit="{{ $id }}"
                                    @checked($block->inherits($field))
                                />
                                <span class="chip__on">{{ __('Default') }}</span>
                                <span class="chip__off">{{ __('Custom') }} · {{ __('reset') }}</span>
                            </label>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
    <noscript><button type="submit" class="btn btn--primary">{{ __('Save settings') }}</button></noscript>
</form>
