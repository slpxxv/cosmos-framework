<?php

declare(strict_types=1);

namespace Cosmos\Framework\Frontend;

use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Framework\PageCache\PageTags;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Layout\Structure;
use Cosmos\Framework\View\PageRenderer;
use Cosmos\Framework\View\Result\Page;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

final readonly class ReactPageRenderer
{
    public function __construct(
        private PageRenderer $renderer,
        private ComponentLocator $components,
        private FileResolver $files,
        private ScopeConfig $config,
    ) {}

    public function toResponse(Page $page, Request $request): Response
    {
        $layout = $this->renderer->layout($page);
        $head = $layout->head();
        if ($page->getTitle() !== null) {
            $head->title = $page->getTitle();
        }

        $head->canonical = $page->getCanonical();
        $tree = $this->node($layout, Layout::ROOT);

        if ($layout->pageLayout() !== null) {
            $head->addBodyClass('page-layout-'.$layout->pageLayout());
        }
        $head->addBodyClass(...array_map(fn (string $h) => str_replace('_', '-', $h), array_slice($page->handles(), 1)));

        $head = [
            'title' => $this->renderer->fullTitle($head->title),
            'canonical' => $head->canonical,
            'meta' => (object) $head->meta,
            'css' => array_map(fn (string $src) => $layout->assets()->url($src), array_keys($head->css)),
            'scripts' => array_map(
                fn (string $src) => ['src' => $layout->assets()->url($src), ...$head->scripts[$src]],
                array_keys($head->scripts),
            ),
            'bodyClass' => implode(' ', $head->bodyClasses),
        ];

        return Inertia::render('Page', ['tree' => $tree, 'head' => $head])
            ->rootView(config('cosmos.frontend.root_view'))
            ->withViewData(['head' => $head, 'styles' => $this->styles($layout)])
            ->toResponse($request)
            ->setStatusCode($page->getStatus());
    }

    /** @return list<array{href: string, css: ?string, attributes: array<string, string>}> */
    private function styles(Layout $layout): array
    {
        $styles = [];
        $limit = (int) config('cosmos.frontend.inline_css');

        foreach ($layout->head()->css as $src => $attributes) {
            $css = null;
            if ($attributes === [] && ! preg_match('#^(https?:)?//#', $src)) {
                $file = $this->files->findStaticFile($src);
                if ($file !== null && filesize($file) <= $limit) {
                    $content = (string) file_get_contents($file);
                    $css = preg_match('#url\(|</style#i', $content) ? null : $content;
                }
            }
            $styles[] = ['href' => $layout->assets()->url($src), 'css' => $css, 'attributes' => $attributes];
        }

        return $styles;
    }

    /** @return array<string, mixed>|null */
    private function node(Layout $layout, string $name): ?array
    {
        $structure = $layout->structure();
        if (! $structure->has($name) || ! $layout->isElementVisible($name)) {
            return null;
        }
        $alias = $structure->alias($name);

        if ($structure->type($name) === Structure::CONTAINER) {
            $children = $this->children($layout, $name);
            if ($children === [] && $structure->attribute($name, 'renderEmpty') !== 'true') {
                return null;
            }

            return array_filter([
                'type' => 'container',
                'name' => $name,
                'alias' => $alias,
                'tag' => $structure->attribute($name, 'htmlTag'),
                'id' => $structure->attribute($name, 'htmlId'),
                'className' => $structure->attribute($name, 'htmlClass'),
                'children' => $children,
            ], fn ($value) => $value !== null);
        }

        $component = $structure->attribute($name, 'component');
        if ($component === null) {
            $html = $layout->renderElement($name);

            return $html === '' ? null : ['type' => 'html', 'name' => $name, 'alias' => $alias, 'html' => $html];
        }

        $block = $layout->getBlock($name);
        $props = $block->getProps();
        app(PageTags::class)->add(...$block->getCacheTags());
        $node = [
            'type' => 'component',
            'name' => $name,
            'alias' => $alias,
            'component' => $this->components->key($component),
            'props' => (object) $props,
            'children' => $this->children($layout, $name),
        ];
        if ($this->config->isSetFlag('dev/debug/template_hints_frontend')) {
            $node['hint'] = $name.' · '.$node['component'];
        }

        return $node;
    }

    /** @return list<array<string, mixed>> */
    private function children(Layout $layout, string $name): array
    {
        return array_values(array_filter(array_map(
            fn (string $child) => $this->node($layout, $child),
            $layout->structure()->children($name),
        )));
    }
}
