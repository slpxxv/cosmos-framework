<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    @foreach ($styles as $style)
        @if ($style['css'] !== null)
            <style data-href="{{ $style['href'] }}">
                {!! $style['css'] !!}
            </style>
        @else
            <link
                rel="stylesheet"
                href="{{ $style['href'] }}"
                @foreach ($style['attributes'] as $k => $v) {{ $k }}="{{ $v }}" @endforeach
            />
        @endif
    @endforeach
    @viteReactRefresh
    @vite(config('cosmos.frontend.entry'))
    <x-inertia::head>
        <title>{{ $head['title'] }}</title>
        @if ($head['canonical'])
            <link data-inertia="canonical" rel="canonical" href="{{ $head['canonical'] }}" />
        @endif
    </x-inertia::head>
</head>
<body class="{{ $head['bodyClass'] }}">
    <x-inertia::app />
    @include('cosmos::private-data')
    @foreach ($head['scripts'] as $script)
        {{-- prettier-ignore --}}
        <script @foreach ($script as $k => $v) {{ $k }}="{{ $v }}" @endforeach></script>
    @endforeach
</body>
</html>
