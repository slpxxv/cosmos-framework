<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Block;

use Cosmos\Backend\Application\Menu\MenuBuilder;
use Cosmos\Backend\Application\Menu\MenuItem;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;

final class Menu extends Template
{
    public function __construct(FileResolver $files, TemplateEngine $engine, private readonly MenuBuilder $menu)
    {
        parent::__construct($files, $engine);
    }

    /** @return array<string, MenuItem> */
    public function getItems(): array
    {
        return $this->menu->tree($this->pageData('active_menu'));
    }

    /** @return list<array{title: ?string, items: list<MenuItem>}> */
    public function getGroups(MenuItem $item): array
    {
        $loose = [];
        $groups = [];
        foreach ($item->children as $child) {
            if ($child->hasChildren()) {
                $groups[] = ['title' => $child->title, 'items' => array_values($child->children)];
            } else {
                $loose[] = $child;
            }
        }

        return $loose === [] ? $groups : [['title' => null, 'items' => $loose], ...$groups];
    }
}
