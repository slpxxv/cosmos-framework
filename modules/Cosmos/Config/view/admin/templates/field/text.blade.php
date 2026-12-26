<input
    class="input{{ $invalid ? ' is-invalid' : '' }}"
    id="{{ $id }}"
    name="{{ $name }}"
    data-inherit-target="{{ $id }}"
    type="{{ $field->type === 'password' ? 'password' : ($field->type === 'number' ? 'number' : ($field->type === 'text' ? 'text' : $field->type)) }}"
    value="{{ $value }}"
    placeholder="{{ $field->placeholder }}"
    @if ($field->type === 'password') autocomplete="new-password" @endif
/>
