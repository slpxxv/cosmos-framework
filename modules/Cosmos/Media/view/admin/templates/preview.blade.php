@php($media = $block->pageData('media'))
<p>
    @if ($media->isImage())
        <img
            src="{{ $block->pageData('url') }}"
            alt="{{ $media->alt() }}"
            style="max-width: min(100%, 32rem); height: auto"
        />
    @endif
</p>
<p><a href="{{ $block->pageData('url') }}" target="_blank" rel="noopener">{{ $block->pageData('url') }}</a></p>
