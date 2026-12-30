<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, nofollow" />
    <title>{{ $documentTitle }}</title>
    <style>
        {!! $styles !!}
    </style>
</head>
<body class="cosmos-error">
    {!! $body !!}
</body>
</html>
