@if ($image)
    <img
        src="{{ $image['src'] }}"
        srcset="{{ $image['srcset'] }}"
        sizes="{{ $image['sizes'] }}"
        width="{{ $image['width'] }}"
        height="{{ $image['height'] }}"
        alt="{{ $image['alt'] }}"
        loading="{{ $image['lazy'] ? 'lazy' : 'eager' }}"
        style="max-width: 100%; height: auto"
    />
@endif
