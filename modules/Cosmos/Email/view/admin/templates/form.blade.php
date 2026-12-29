@php($email = $block->pageData('email'))
@php($override = $block->pageData('override'))
<form
    id="email-form"
    method="post"
    action="{{ route('admin.email-templates.update', $email->code) }}"
    novalidate
    data-unsaved-guard
>
    @csrf
    @method('PUT')
    <section class="form-panel">
        <h2 class="form-panel__head">{{ __('Text') }}</h2>
        <div class="form-panel__body">
            <div class="form-row">
                <label for="subject" class="required">{{ __('Subject') }}</label>
                <div class="form-row__control">
                    <input
                        class="input @error('subject') is-invalid @enderror"
                        id="subject"
                        name="subject"
                        value="{{ old('subject', $override?->subject ?? __($email->subject)) }}"
                    />
                    @error('subject')
                        <span class="field__error">{{ $message }}</span>
                    @enderror
                </div>
            </div>
            <div class="form-row">
                <label for="body" class="required">{{ __('Text') }}</label>
                <div class="form-row__control">
                    <textarea
                        class="input @error('body') is-invalid @enderror"
                        id="body"
                        name="body"
                        rows="12"
                    >{{ old('body', $override?->body) }}</textarea>
                    @error('body')
                        <span class="field__error">{{ $message }}</span>
                    @enderror
                    <span class="field__comment">
                        {{ __('Plain text; a blank line starts a paragraph. Until you save one, the template of the theme is sent.') }} {{ __('Placeholders:') }}
                        @foreach ([...$email->variables, 'site_name'] as $variable)
                            <code>@{{ {{ $variable }} }}</code>
                        @endforeach
                    </span>
                </div>
            </div>
        </div>
    </section>
</form>
