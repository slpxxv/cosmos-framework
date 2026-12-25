<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Layout;

use Cosmos\Framework\Acl\Authorization;
use Cosmos\Framework\Config\ScopeConfig;
use Cosmos\Framework\PageCache\PageTags;
use Cosmos\Framework\Segment\SegmentContext;
use Cosmos\Framework\View\Asset\AssetRepository;
use Cosmos\Framework\View\DesignContext;
use Cosmos\Framework\View\Element\AbstractBlock;
use Cosmos\Framework\View\Element\BlockFactory;
use Cosmos\Framework\View\Element\Template;

final class Layout
{
    public const string ROOT = 'root';

    private readonly Structure $structure;

    private readonly PageHead $head;

    /** @var array<string, AbstractBlock> */
    private array $blocks = [];

    /** @var array<string, mixed> */
    private array $pageData = [];

    /** @var list<string> */
    private array $handles = [];

    private ?bool $hints = null;

    private ?string $pageLayout = null;

    public function __construct(
        private readonly LayoutLoader $loader,
        private readonly BlockFactory $blockFactory,
        private readonly Authorization $authorization,
        private readonly ScopeConfig $config,
        private readonly AssetRepository $assets,
        private readonly DesignContext $design,
        private readonly LayoutReader $reader = new LayoutReader,
        private readonly ?SegmentContext $segments = null,
    ) {
        $this->structure = new Structure;
        $this->head = new PageHead;
    }

    /** @param list<string> $handles */
    public function load(array $handles): self
    {
        $merged = $this->loader->load($handles);
        $this->handles = $merged->handles;
        $this->pageLayout = $merged->pageLayout;

        $this->reader->read([...$merged->page, ...$merged->layout], $this->structure, $this->head);

        return $this;
    }

    public function structure(): Structure
    {
        return $this->structure;
    }

    public function head(): PageHead
    {
        return $this->head;
    }

    public function assets(): AssetRepository
    {
        return $this->assets;
    }

    public function pageLayout(): ?string
    {
        return $this->pageLayout;
    }

    /** @return list<string> */
    public function handles(): array
    {
        return $this->handles;
    }

    /** @param array<string, mixed> $data */
    public function setPageData(array $data): self
    {
        $this->pageData = array_replace($this->pageData, $data);

        return $this;
    }

    public function pageData(?string $key = null, mixed $default = null): mixed
    {
        return $key === null ? $this->pageData : data_get($this->pageData, $key, $default);
    }

    public function getBlock(string $name): ?AbstractBlock
    {
        if (isset($this->blocks[$name])) {
            return $this->blocks[$name];
        }
        if ($this->structure->type($name) !== Structure::BLOCK) {
            return null;
        }

        $attributes = $this->structure->attributes($name);
        $block = $this->blockFactory->create($attributes['class'], $attributes['arguments'] ?? []);
        $block->setLayout($this)->setNameInLayout($name);
        if ($block instanceof Template && isset($attributes['template'])) {
            $block->setTemplate($attributes['template']);
        }

        return $this->blocks[$name] = $block;
    }

    public function childBlock(string $parent, string $alias): ?AbstractBlock
    {
        $name = $this->structure->childByAlias($parent, $alias);

        return $name === null ? null : $this->getBlock($name);
    }

    public function renderElement(string $name): string
    {
        if (! $this->structure->has($name) || ! $this->isElementVisible($name)) {
            return '';
        }

        return $this->structure->type($name) === Structure::CONTAINER
            ? $this->renderContainer($name)
            : $this->renderBlock($name);
    }

    public function renderChildren(string $parent, ?string $alias = null): string
    {
        if ($alias !== null) {
            $name = $this->structure->childByAlias($parent, $alias);

            return $name === null ? '' : $this->renderElement($name);
        }

        $html = '';
        foreach ($this->structure->children($parent) as $child) {
            $html .= $this->renderElement($child);
        }

        return $html;
    }

    private function renderContainer(string $name): string
    {
        $html = $this->renderChildren($name);
        $tag = $this->structure->attribute($name, 'htmlTag');
        if ($tag === null || ($html === '' && $this->structure->attribute($name, 'renderEmpty') !== 'true')) {
            return $html;
        }

        $attributes = '';
        foreach (['htmlId' => 'id', 'htmlClass' => 'class'] as $key => $attribute) {
            $value = $this->structure->attribute($name, $key);
            if ($value !== null && $value !== '') {
                $attributes .= sprintf(' %s="%s"', $attribute, e($value));
            }
        }

        return sprintf('<%1$s%2$s>%3$s</%1$s>', $tag, $attributes, $html);
    }

    private function renderBlock(string $name): string
    {
        $block = $this->getBlock($name);
        if ($block === null) {
            return '';
        }

        $html = $block->toHtml();
        app(PageTags::class)->add(...$block->getCacheTags());

        return $this->hintsEnabled() ? $this->withHint($name, $block, $html) : $html;
    }

    public function isElementVisible(string $name): bool
    {
        $attributes = $this->structure->attributes($name);

        if (($attributes['display'] ?? 'true') === 'false') {
            return false;
        }
        if (isset($attributes['ifconfig']) && ! $this->config->isSetFlag($attributes['ifconfig'])) {
            return false;
        }
        if (isset($attributes['acl']) && ! $this->authorization->isAllowed($attributes['acl'])) {
            return false;
        }
        if (isset($attributes['segment']) && $this->segments?->matches($attributes['segment']) === false) {
            return false;
        }

        return true;
    }

    private function hintsEnabled(): bool
    {
        return $this->hints ??= $this->config->isSetFlag('dev/debug/template_hints_'.$this->design->area()->value);
    }

    private function withHint(string $name, AbstractBlock $block, string $html): string
    {
        $file = $block instanceof Template && $block->getTemplate() !== ''
            ? str_replace(base_path().'/', '', $block->getTemplateFile())
            : '';

        return sprintf(
            '<div class="cosmos-hint" style="outline:1px dashed #d33;position:relative">'
            .'<span style="position:absolute;top:0;left:0;z-index:999;background:#d33;color:#fff;font:11px/1.4 monospace;padding:1px 4px" title="%s">%s</span>%s</div>',
            e($block::class),
            e($name.($file ? ' · '.$file : '')),
            $html,
        );
    }
}
