<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Block;

use Cosmos\Backend\Application\Menu\MenuBuilder;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;

final class Breadcrumbs extends Template
{
    public function __construct(FileResolver $files, TemplateEngine $engine, private readonly MenuBuilder $menu)
    {
        parent::__construct($files, $engine);
    }

    /** @return list<array{label: string, url: ?string}> */
    public function getCrumbs(): array
    {
        $crumbs = [];
        foreach ($this->menu->trail($this->pageData('active_menu')) as $item) {
            // The section and the pages; the captions of the second column are not places
            if ($item->parent === null || $item->route !== null) {
                $crumbs[] = ['label' => $item->title, 'url' => $item->url()];
            }
        }

        $title = $this->getLayout()->head()->title;
        if ($title !== '' && (end($crumbs)['label'] ?? null) !== $title) {
            $crumbs[] = ['label' => $title, 'url' => null];
        }

        return $crumbs;
    }
}
