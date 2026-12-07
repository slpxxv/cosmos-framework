<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Result;

use Closure;
use Cosmos\Framework\Frontend\ReactPageRenderer;
use Cosmos\Framework\PageCache\CachePage;
use Cosmos\Framework\PageCache\PageTags;
use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\CanonicalUrl;
use Cosmos\Framework\View\DesignContext;
use Cosmos\Framework\View\PageRenderer;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

final class Page implements Responsable
{
    /** @var list<string> */
    private array $handles;

    private ?string $title = null;

    /** @var array<string, mixed> */
    private array $data = [];

    /** @var list<Closure> */
    private array $callbacks = [];

    private int $status = 200;

    private ?int $cacheFor = null;

    private function __construct(string ...$handles)
    {
        $this->handles = array_values(array_unique(['default', ...$handles]));
    }

    public static function make(string ...$handles): self
    {
        return new self(...$handles);
    }

    public function addHandle(string ...$handles): self
    {
        $this->handles = array_values(array_unique([...$this->handles, ...$handles]));

        return $this;
    }

    public function title(string $title): self
    {
        $this->title = $title;

        return $this;
    }

    /** @param array<string, mixed>|string $key */
    public function with(array|string $key, mixed $value = null): self
    {
        $this->data = array_replace($this->data, is_array($key) ? $key : [$key => $value]);

        return $this;
    }

    public function tap(Closure $callback): self
    {
        $this->callbacks[] = $callback;

        return $this;
    }

    public function status(int $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function cacheable(?int $seconds = null): self
    {
        $this->cacheFor = $seconds ?? (int) config('cosmos.page_cache.ttl');

        return $this;
    }

    /** @var list<string> */
    private array $tags = [];

    public function tag(string ...$tags): self
    {
        $this->tags = [...$this->tags, ...$tags];

        return $this;
    }

    private ?string $canonical = null;

    public function canonical(string $url): self
    {
        $this->canonical = $url;

        return $this;
    }

    public function getCanonical(): ?string
    {
        if ($this->canonical !== null || $this->cacheFor === null || $this->status !== 200) {
            return $this->canonical;
        }

        return app(CanonicalUrl::class)->for(request());
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    /** @return list<string> */
    public function handles(): array
    {
        return $this->handles;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    /** @return array<string, mixed> */
    public function data(): array
    {
        return $this->data;
    }

    /** @return list<Closure> */
    public function callbacks(): array
    {
        return $this->callbacks;
    }

    public function render(): string
    {
        return app(PageRenderer::class)->render($this);
    }

    public function toResponse($request): SymfonyResponse
    {
        app(PageTags::class)->add(...$this->tags);

        if ($this->cacheFor !== null && $this->impersonal($request)) {
            $request->attributes->set(CachePage::CACHEABLE, $this->cacheFor);
        }

        if (config('cosmos.frontend.renderer') === 'react' && app(DesignContext::class)->area() === Area::Frontend) {
            return app(ReactPageRenderer::class)->toResponse($this, $request);
        }

        return new Response($this->render(), $this->status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    private function impersonal(Request $request): bool
    {
        if ($request->hasSession()) {
            $session = $request->session();
            if ($session->has('errors') || $session->get('_flash.old', []) !== [] || $session->get('_flash.new', []) !== []) {
                return false;
            }
        }

        return array_diff(array_keys(Inertia::getShared()), ['errors']) === [];
    }
}
