<dialog class="palette" id="palette" aria-label="{{ __('Jump to') }}">
    <div class="palette__search">
        <svg aria-hidden="true"><use href="#i-search" /></svg>
        <input
            type="text"
            placeholder="{{ __('Jump to a page…') }}"
            autocomplete="off"
            spellcheck="false"
            data-palette-input
        />
        <kbd>esc</kbd>
    </div>
    <ul class="palette__list" role="listbox" data-palette-list></ul>
    <p class="palette__empty" hidden data-palette-empty>{{ __('No matching pages.') }}</p>
</dialog>
