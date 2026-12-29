<?php

declare(strict_types=1);

namespace Cosmos\Framework\PageCache;

use Closure;
use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Segment\SegmentContext;
use Cosmos\Framework\View\Asset\ViteManifest;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final readonly class CachePage
{
    public const string CACHEABLE = 'cosmos.page_cache.ttl';

    public const string PRIVATE_COOKIE = 'cosmos_private';

    public const string BYPASS_COOKIE = 'cosmos_nocache';

    private const string HEADER = 'X-Cosmos-Cache';

    private const array STORED_HEADERS = ['Content-Type', 'Vary', 'X-Inertia'];

    public function __construct(
        private Container $container,
        private CacheManager $cache,
        private SegmentContext $segments,
        private ModuleRegistry $modules,
        private ViteManifest $vite,
        private PageTags $tags,
    ) {}

    public function handle(Request $request, Closure $next): SymfonyResponse
    {
        $this->tags->reset();
        $vary = new VaryCookie((string) config('app.key'));
        $lookup = $vary->decode($request->cookies->get(VaryCookie::NAME));
        $eligible = $this->eligible($request);
        $key = $eligible ? $this->key($request, $lookup) : '';

        if ($eligible && ($hit = $this->cache->get('page', $key)) !== null) {
            $stored = $hit['tags'] ?? [];
            $current = $this->cache->tagVersions(array_map(strval(...), array_keys($stored)));
            if ($current === $stored) {
                return new Response($hit['content'], 200, [...$hit['headers'], 'Cache-Control' => 'no-cache, private', self::HEADER => 'HIT']);
            }
            $this->tags->prime($current);
        }

        $response = $next($request);

        if (! $request->hasSession()) {
            return $response;
        }

        $segments = $this->segments->all($request);

        if ($eligible && $this->storable($request, $response) && $segments === $lookup) {
            $this->cache->put('page', $key, [
                'content' => $response->getContent(),
                'tags' => $this->tags->all(),
                'headers' => array_filter(array_combine(
                    self::STORED_HEADERS,
                    array_map(fn (string $name) => $response->headers->get($name), self::STORED_HEADERS),
                )),
            ], (int) $request->attributes->get(self::CACHEABLE));
            $response->headers->set(self::HEADER, 'MISS');
        }

        $this->writeCookies($request, $response, $vary, $segments);

        return $response;
    }

    private function eligible(Request $request): bool
    {
        $admin = trim((string) config('cosmos.admin_path'), '/');

        return $request->isMethod('GET')
            && ($admin === '' || ! $request->is($admin, $admin.'/*'))
            && config('cosmos.page_cache.enabled')
            && $this->cache->isEnabled('page')
            && ! $request->cookies->has(self::BYPASS_COOKIE)
            && ! $request->headers->has('Authorization')
            && ! $request->headers->has('X-Inertia-Partial-Component');
    }

    private function storable(Request $request, SymfonyResponse $response): bool
    {
        if ($response->getStatusCode() !== 200 || ! $request->attributes->has(self::CACHEABLE)) {
            return false;
        }
        foreach ((array) config('cosmos.page_cache.skip_guards') as $guard) {
            if (config("auth.guards.{$guard}") !== null && auth()->guard($guard)->check()) {
                return false;
            }
        }
        $token = $request->session()->token();

        return $token === null || ! str_contains((string) $response->getContent(), $token);
    }

    /** @param array<string, string> $segments */
    private function key(Request $request, array $segments): string
    {
        $query = $request->query->all();
        ksort($query);

        return hash('sha256', (string) json_encode([
            $request->getSchemeAndHttpHost().$request->getBaseUrl().$request->getPathInfo(),
            $query,
            $segments,
            $request->headers->has('X-Inertia'),
            $request->headers->get('X-Inertia-Version'),
            $this->vite->hash(),
        ]));
    }

    /** @param array<string, string> $segments */
    private function writeCookies(Request $request, SymfonyResponse $response, VaryCookie $vary, array $segments): void
    {
        $minutes = (int) config('session.lifetime', 120);
        $expires = time() + $minutes * 60;

        $this->cookie($request, $response, VaryCookie::NAME, $segments === [] ? null : $vary->encode($segments, $expires), $expires, true);

        $private = [];
        foreach ($this->modules->collect('private.php') as $providers) {
            foreach ($providers as $class) {
                $private += $this->container->make($class)->data($request);
            }
        }
        $this->cookie($request, $response, self::PRIVATE_COOKIE, $private === [] ? null : (string) json_encode($private), $expires, false);

        $pending = $request->session()->get('_flash.old', []) !== [];
        $this->cookie($request, $response, self::BYPASS_COOKIE, $pending ? '1' : null, time() + 60, true);
    }

    private function cookie(Request $request, SymfonyResponse $response, string $name, ?string $value, int $expires, bool $httpOnly): void
    {
        if ($value === null && ! $request->cookies->has($name)) {
            return;
        }

        $response->headers->setCookie(new Cookie(
            $name,
            $value,
            $value === null ? 1 : $expires,
            (string) config('session.path', '/'),
            config('session.domain'),
            config('session.secure') ?? $request->isSecure(),
            $httpOnly,
            false,
            Cookie::SAMESITE_LAX,
        ));
    }
}
