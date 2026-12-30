<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\Application\Service;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\UrlRewrite\Domain\Exception\InvalidUrlRewrite;
use Cosmos\UrlRewrite\Domain\Model\Path;
use Cosmos\UrlRewrite\Domain\Model\UrlRewrite;
use Cosmos\UrlRewrite\Domain\Repository\ReservedPaths;
use Cosmos\UrlRewrite\Domain\Repository\UrlRewriteRepository;
use Illuminate\Database\ConnectionInterface;

final readonly class UrlRewriter
{
    public function __construct(
        private UrlRewriteRepository $rewrites,
        private ReservedPaths $reserved,
        private CacheManager $cache,
        private ConnectionInterface $db,
    ) {}

    public function assign(string $type, int $entityId, string $path): UrlRewrite
    {
        $wanted = UrlRewrite::forEntity($path, $type, $entityId);
        $current = $this->rewrites->findForEntity($type, $entityId);
        if ($current?->path() === $wanted->path()) {
            return $current;
        }

        return $this->change(function () use ($wanted, $current): UrlRewrite {
            $this->claim($wanted->path(), $current?->id);
            if ($current === null) {
                return $this->rewrites->save($wanted);
            }

            $old = $current->path();
            $current->moveTo($wanted->path());
            $saved = $this->rewrites->save($current);
            $this->repoint($old, $saved->path());
            $this->rewrites->save(UrlRewrite::redirect($old, $saved->path()));
            $this->purge($old);

            return $saved;
        });
    }

    public function redirect(string $path, string $to, int $status = 301, ?int $id = null): UrlRewrite
    {
        return $this->change(function () use ($path, $to, $status, $id): UrlRewrite {
            $new = UrlRewrite::redirect($path, $to, $status);
            $this->claim($new->path(), $id);
            if ($id === null) {
                return $this->rewrites->save($new);
            }

            $current = $this->rewrites->find($id) ?? throw InvalidUrlRewrite::because('Rewrite not found.');
            $this->purge($current->path());
            $current->moveTo($path);
            $current->redirectTo($to, $status);

            return $this->rewrites->save($current);
        });
    }

    public function remove(string $type, int $entityId): void
    {
        $current = $this->rewrites->findForEntity($type, $entityId);
        if ($current !== null) {
            $this->delete($current->id);
        }
    }

    public function delete(int $id): void
    {
        $this->change(function () use ($id): void {
            $rewrite = $this->rewrites->find($id);
            if ($rewrite === null) {
                return;
            }
            if (! $rewrite->isRedirect()) {
                foreach ($this->rewrites->redirectsTo($rewrite->path()) as $redirect) {
                    $this->rewrites->delete($redirect->id);
                }
            }
            $this->rewrites->delete($id);
            $this->purge($rewrite->path());
        });
    }

    public function url(string $type, int $entityId): ?string
    {
        $rewrite = $this->rewrites->findForEntity($type, $entityId);

        return $rewrite === null ? null : '/'.$rewrite->path();
    }

    public function freePath(string $path): string
    {
        $base = Path::normalize($path);
        for ($candidate = $base, $i = 2; $this->rewrites->findByPath($candidate) !== null || $this->reserved->isReserved($candidate); $i++) {
            $candidate = "{$base}-{$i}";
        }

        return $candidate;
    }

    private function claim(string $path, ?int $ownId): void
    {
        if ($this->reserved->isReserved($path)) {
            throw InvalidUrlRewrite::because('"/:path" is already used by the application.', ['path' => (string) $path]);
        }
        $holder = $this->rewrites->findByPath($path);
        if ($holder !== null && $holder->id !== $ownId) {
            if (! $holder->isRedirect()) {
                throw InvalidUrlRewrite::because('"/:path" is already taken.', ['path' => (string) $path]);
            }
            $this->rewrites->delete($holder->id);
        }
        $this->purge($path);
    }

    private function repoint(string $from, string $to): void
    {
        foreach ($this->rewrites->redirectsTo($from) as $redirect) {
            if ($redirect->path() === $to) {
                $this->rewrites->delete($redirect->id);

                continue;
            }
            $redirect->redirectTo($to, $redirect->status());
            $this->rewrites->save($redirect);
        }
    }

    private function purge(string $path): void
    {
        $this->cache->flushTags('url:'.$path, 'sitemap');
    }

    /**
     * @template T
     *
     * @param  \Closure(): T  $callback
     * @return T
     */
    private function change(\Closure $callback): mixed
    {
        return $this->db->transaction($callback);
    }
}
