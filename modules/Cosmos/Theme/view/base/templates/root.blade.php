<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    @unless (request()->attributes->has(\Cosmos\Framework\PageCache\CachePage::CACHEABLE))
        <meta name="csrf-token" content="{{ csrf_token() }}" />
    @endunless
    <title>{{ $title }}</title>
    @if ($head->canonical)
        <link rel="canonical" href="{{ $head->canonical }}" />
    @endif
    @foreach ($head->meta as $name => $content)
        <meta name="{{ $name }}" content="{{ $content }}" />
    @endforeach
    @foreach ($head->css as $src => $attributes)
        <link
            rel="stylesheet"
            href="{{ $assets->url($src) }}"
            @foreach ($attributes as $k => $v) {{ $k }}="{{ $v }}" @endforeach
        />
    @endforeach
</head>
<body class="{{ implode(' ', $head->bodyClasses) }}">
    {!! $body !!}
    @include('cosmos::private-data')
    @foreach ($head->scripts as $src => $attributes)
        {{-- prettier-ignore --}}
        <script src="{{ $assets->url($src) }}" @foreach ($attributes as $k => $v) {{ $k }}="{{ $v }}" @endforeach></script>
    @endforeach
</body>
</html>
