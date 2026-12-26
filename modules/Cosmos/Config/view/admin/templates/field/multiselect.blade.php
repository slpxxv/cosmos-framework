@php($selected = array_map('strval', (array) $value))
<input type="hidden" name="{{ substr($name, 0, -2) }}" value="" data-inherit-target="{{ $id }}" />
<select
    class="select{{ $invalid ? ' is-invalid' : '' }}"
    id="{{ $id }}"
    name="{{ $name }}"
    data-inherit-target="{{ $id }}"
    multiple
>
    @foreach ($block->getOptions($field) as $optionValue => $label)
        <option value="{{ $optionValue }}" @selected(in_array((string) $optionValue, $selected, true))>
            {{ $label }}
        </option>
    @endforeach
</select>
