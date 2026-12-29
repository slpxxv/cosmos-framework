@php($phrase = $block->pageData('phrase'))
@php($locale = $block->pageData('locale'))
<form
    id="translation-form"
    method="post"
    action="{{ route('admin.translations.update', [$locale, $phrase->id]) }}"
    novalidate
    data-unsaved-guard
>
    @csrf
    @method('PUT')
    <section class="form-panel">
        <h2 class="form-panel__head">{{ $block->pageData('language') }}</h2>
        <div class="form-panel__body">
            <div class="form-row">
                <span class="form-row__label">{{ __('Phrase') }}</span>
                <div class="form-row__control">
                    <p>{{ $phrase->source }}</p>
                    @if ($phrase->key !== $phrase->source)
                        <code>{{ $phrase->key }}</code>
                    @endif
                </div>
            </div>
            @if ($phrase->custom !== null && $phrase->file !== null)
                <div class="form-row">
                    <span class="form-row__label">{{ __('Text of the file') }}</span>
                    <div class="form-row__control">
                        <p lang="{{ $locale }}">{{ $phrase->file }}</p>
                    </div>
                </div>
            @endif
            <div class="form-row">
                <label for="value" class="required">{{ __('Translation') }}</label>
                <div class="form-row__control">
                    <textarea
                        class="input"
                        id="value"
                        name="value"
                        rows="4"
                        lang="{{ $locale }}"
                    >{{ old('value', $phrase->text()) }}</textarea>
                    @error('value')
                        <span class="field__error">{{ $message }}</span>
                    @enderror
                    <span class="field__comment">{{ __('Keep the words starting with a colon, for example :name; they are replaced with values. Plural forms are separated by |.') }}</span>
                </div>
            </div>
        </div>
    </section>
</form>
