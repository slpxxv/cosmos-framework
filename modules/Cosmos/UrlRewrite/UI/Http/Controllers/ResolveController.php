<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\UI\Http\Controllers;

use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\PageCache\PageTags;
use Cosmos\UrlRewrite\Domain\Repository\UrlRewriteRepository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class ResolveController
{
    public function __construct(
        private UrlRewriteRepository $rewrites,
        private ModuleRegistry $modules,
        private Container $container,
        private PageTags $tags,
    ) {}

    public function __invoke(Request $request): Responsable|Response
    {
        $path = mb_strtolower(trim($request->decodedPath(), '/'));
        $this->tags->add('url:'.$path);
        $rewrite = $this->rewrites->findByPath($path) ?? abort(404);

        if ($rewrite->isRedirect()) {
            $target = $rewrite->target();
            $url = str_starts_with($target, 'http') ? $target : url($target);
            $query = $request->getQueryString();

            return new RedirectResponse($query === null || str_contains($url, '?') ? $url : "{$url}?{$query}", $rewrite->status());
        }

        $request->attributes->set('cosmos.canonical_path', $rewrite->path());

        foreach ($this->modules->collect('url_handlers.php') as $handlers) {
            if (isset($handlers[$rewrite->entityType()])) {
                return $this->container->make($handlers[$rewrite->entityType()])->handle($request, $rewrite->entityId());
            }
        }

        abort(404);
    }
}
