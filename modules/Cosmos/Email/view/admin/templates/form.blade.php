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
                        class="input"
                        id="subject"
                        name="subject"
                        value="{{ old('subject', $override?->subject ?? __($email->subject)) }}"
                    />
                </div>
            </div>
            <div class="form-row">
                <label for="body" class="required">{{ __('Text') }}</label>
                <div class="form-row__control">
                    <textarea
                        class="input"
                        id="body"
                        name="body"
                        rows="12"
                    >{{ old('body', $override?->body) }}</textarea>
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
