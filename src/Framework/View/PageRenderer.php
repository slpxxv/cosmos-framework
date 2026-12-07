<?php

declare(strict_types=1);

namespace Cosmos\Framework\View;

use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Framework\View\Layout\Layout;
use Cosmos\Framework\View\Result\Page;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\HtmlString;

final readonly class PageRenderer
{
    public function __construct(
        private Container $container,
        private FileResolver $files,
        private TemplateEngine $engine,
        private ScopeConfig $config,
        private string $rootTemplate,
    ) {}

    public function layout(Page $page): Layout
    {
        $layout = $this->container->make(Layout::class)->load($page->handles());
        $layout->setPageData($page->data());
        foreach ($page->callbacks() as $callback) {
            $callback($layout);
        }

        return $layout;
    }

    public function render(Page $page): string
    {
        $layout = $this->layout($page);
        $head = $layout->head();

        if ($page->getTitle() !== null) {
            $head->title = $page->getTitle();
        }

        $head->canonical = $page->getCanonical();

        $body = $layout->renderElement(Layout::ROOT);
        if ($layout->pageLayout() !== null) {
            $head->addBodyClass('page-layout-'.$layout->pageLayout());
        }
        $head->addBodyClass(...array_map(fn (string $h) => str_replace('_', '-', $h), array_slice($page->handles(), 1)));

        return $this->engine->render($this->files->template($this->rootTemplate), [
            'head' => $head,
            'layout' => $layout,
            'assets' => $layout->assets(),
            'title' => $this->fullTitle($head->title),
            'body' => new HtmlString($body),
        ]);
    }

    public function fullTitle(string $title): string
    {
        $prefix = (string) $this->config->getValue('design/head/title_prefix');
        $suffix = (string) $this->config->getValue('design/head/title_suffix');
        $default = (string) $this->config->getValue('design/head/default_title');

        return trim($prefix.' '.($title !== '' ? $title : $default).' '.$suffix);
    }
}
