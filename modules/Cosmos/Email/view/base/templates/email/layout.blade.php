<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
</head>
<body
    style="
        margin: 0;
        background: #f4f4f5;
        font:
            16px/1.6 -apple-system,
            'Segoe UI',
            sans-serif;
        color: #1b1c1f;
    "
>
    <div style="max-width: 36rem; margin: 0 auto; padding: 2rem 1rem">
        <p style="font-weight: 600">{{ $site_name }}</p>
        <div style="background: #fff; border-radius: 8px; padding: 1.5rem; overflow-wrap: anywhere">{{ $content }}</div>
    </div>
</body>
</html>
