<?php

declare(strict_types=1);

namespace Cosmos\Seo\Infrastructure\Url;

final class SiteUrl
{
    public function to(string $path): string
    {
        $path = implode('/', array_map(rawurlencode(...), explode('/', ltrim($path, '/'))));

        return rtrim((string) config('app.url'), '/').'/'.$path;
    }

    public function matches(string $requestHost): bool
    {
        return parse_url((string) config('app.url'), PHP_URL_HOST) !== 'localhost' || $requestHost === 'localhost';
    }
}
