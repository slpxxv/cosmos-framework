<input type="hidden" name="{{ $name }}" value="0" data-inherit-target="{{ $id }}" />
<label class="switch">
    <input
        type="checkbox"
        id="{{ $id }}"
        name="{{ $name }}"
        value="1"
        data-inherit-target="{{ $id }}"
        @checked(filter_var($value, FILTER_VALIDATE_BOOL))
    />
    <span class="switch__track" aria-hidden="true"></span>
    <span class="switch__text">{{ filter_var($value, FILTER_VALIDATE_BOOL) ? __('Enabled') : __('Disabled') }}</span>
</label>
