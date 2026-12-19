<?php

declare(strict_types=1);

namespace Cosmos\Seo\Infrastructure\Url;

use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Framework\View\CanonicalUrl;
use Illuminate\Http\Request;

final readonly class RequestCanonicalUrl implements CanonicalUrl
{
    public function __construct(
        private ScopeConfig $config,
        private SiteUrl $site,
    ) {}

    public function for(Request $request): ?string
    {
        if (! $this->config->isSetFlag('seo/meta/canonical') || ! $this->site->matches($request->getHost())) {
            return null;
        }

        $url = $this->site->to($request->attributes->get('cosmos.canonical_path') ?? $request->decodedPath());
        $url = str_ends_with($url, '//') ? rtrim($url, '/').'/' : $url;
        $page = $request->query('page');

        return is_string($page) && ctype_digit($page) && $page > 1 ? "{$url}?page={$page}" : $url;
    }
}
