<textarea
    class="textarea{{ $invalid ? ' is-invalid' : '' }}"
    id="{{ $id }}"
    name="{{ $name }}"
    data-inherit-target="{{ $id }}"
    placeholder="{{ $field->placeholder }}"
>{{ $value }}</textarea>