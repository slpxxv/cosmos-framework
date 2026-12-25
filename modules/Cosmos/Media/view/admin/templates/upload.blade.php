<form method="post" action="{{ route('admin.media.store') }}" enctype="multipart/form-data" class="form-panel">
    @csrf
    <h2 class="form-panel__head">{{ __('Upload') }}</h2>
    <div class="form-panel__body">
        <div class="form-row">
            <label for="files">{{ __('Files') }}</label>
            <div class="form-row__control">
                <input
                    id="files"
                    type="file"
                    name="files[]"
                    multiple
                    required
                    accept="image/jpeg,image/png,image/webp,image/gif,application/pdf"
                />
                <span class="field__comment">{{ __('JPEG, PNG, WebP, GIF or PDF. The server accepts up to :size per file.', ['size' => ini_get('upload_max_filesize')]) }}</span>
                @error('files')
                    <span class="field__error">{{ $message }}</span>
                @enderror
            </div>
        </div>
        <div class="form-row">
            <span></span>
            <div class="form-row__control">
                <button type="submit" class="btn btn--primary">{{ __('Upload') }}</button>
            </div>
        </div>
    </div>
</form>
