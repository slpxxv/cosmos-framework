<select
    class="select{{ $invalid ? ' is-invalid' : '' }}"
    id="{{ $id }}"
    name="{{ $name }}"
    data-inherit-target="{{ $id }}"
>
    @foreach ($block->getOptions($field) as $optionValue => $label)
        <option value="{{ $optionValue }}" @selected((string) $optionValue === (string) $value)>{{ $label }}</option>
    @endforeach
</select>
