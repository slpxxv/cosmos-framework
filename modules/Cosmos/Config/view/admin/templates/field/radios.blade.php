<div class="radios" id="{{ $id }}">
    @foreach ($block->getOptions($field) as $optionValue => $label)
        <label class="check"
            ><input
                type="radio"
                name="{{ $name }}"
                value="{{ $optionValue }}"
                data-inherit-target="{{ $id }}"
                @checked((string) $optionValue === (string) $value)
            />
            <span>{{ $label }}</span></label>
    @endforeach
</div>
