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

    /**
     * The top level of the menu: each section with its link and, grouped for the second column, its pages.
     *
     * @return list<array{item: MenuItem, url: ?string, groups: list<array{title: ?string, items: list<MenuItem>}>}>
     */
    public function getSections(): array
    {
        $sections = [];
        foreach ($this->menu->tree($this->pageData('active_menu')) as $item) {
            $groups = $this->groups($item);
            $sections[] = [
                'item' => $item,
                'url' => $item->url() ?? ($groups[0]['items'][0] ?? null)?->url(),
                'groups' => $groups,
            ];
        }

        return $sections;
    }

    /** @return list<array{title: ?string, items: list<MenuItem>}> */
    private function groups(MenuItem $section): array
    {
        $loose = [];
        $groups = [];
        foreach ($section->children as $child) {
            if ($child->hasChildren()) {
                $groups[] = ['title' => $child->title, 'items' => $this->links($child)];
            } else {
                $loose[] = $child;
            }
        }
        // A section that is a page itself stays reachable above its subpages
        if ($section->route !== null && $section->hasChildren()) {
            array_unshift($loose, $section);
        }

        return $loose === [] ? $groups : [['title' => null, 'items' => $loose], ...$groups];
    }

    /** @return list<MenuItem> the item and everything under it that leads somewhere */
    private function links(MenuItem $item): array
    {
        $links = $item->route !== null ? [$item] : [];
        foreach ($item->children as $child) {
            array_push($links, ...$this->links($child));
        }

        return $links;
    }
}
