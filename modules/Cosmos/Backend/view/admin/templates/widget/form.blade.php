@php($values = $block->getValues())
<form
    id="{{ $block->getForm()->id() }}"
    method="post"
    action="{{ $block->getData('action') }}"
    novalidate
    data-unsaved-guard
>
    @csrf
    @if ($block->getData('method', 'POST') !== 'POST') @method($block->getData('method')) @endif

    <section class="form-panel">
        <h2 class="form-panel__head">{{ $block->getForm()->title() }}</h2>
        <div class="form-panel__body">
            @foreach ($block->getFields() as $field)
                @php($value = $field->type === 'password' ? '' : old($field->name, $values[$field->name] ?? null))
                <div class="form-row">
                    <label
                        for="{{ $field->name }}"
                        @class(['required' => $field->isRequired()])
                    >{{ $field->label }}</label>
                    <div class="form-row__control">
                        @if ($field->type === 'textarea')
                            <textarea
                                class="input @error($field->name) is-invalid @enderror"
                                id="{{ $field->name }}"
                                name="{{ $field->name }}"
                                rows="8"
                                @readonly($field->readonly)
                            >{{ $value }}</textarea>
                        @elseif (in_array($field->type, ['select', 'multiselect'], true))
                            @php($selected = array_map('strval', (array) $value))
                            <select
                                class="select"
                                id="{{ $field->name }}"
                                name="{{ $field->name }}{{ $field->type === 'multiselect' ? '[]' : '' }}"
                                @multiple($field->type === 'multiselect')
                                @disabled($field->readonly)
                            >
                                @if ($field->type === 'select' && ! $field->isRequired())
                                    <option value="">—</option>
                                @endif
                                @foreach ($field->options as $key => $label)
                                    <option value="{{ $key }}" @selected(in_array((string) $key, $selected, true))>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        @elseif ($field->type === 'toggle')
                            <select
                                class="select"
                                id="{{ $field->name }}"
                                name="{{ $field->name }}"
                                @disabled($field->readonly)
                            >
                                <option value="1" @selected((bool) $value)>{{ __('Yes') }}</option>
                                <option value="0" @selected(! $value)>{{ __('No') }}</option>
                            </select>
                        @else
                            <input
                                class="input @error($field->name) is-invalid @enderror"
                                id="{{ $field->name }}"
                                name="{{ $field->name }}"
                                type="{{ $field->type }}"
                                value="{{ $value }}"
                                @readonly($field->readonly)
                            />
                        @endif
                        @if ($field->comment)
                            <span class="field__comment">{{ $field->comment }}</span>
                        @endif
                        @error($field->name)
                            <span class="field__error">{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            @endforeach
        </div>
    </section>
</form>
