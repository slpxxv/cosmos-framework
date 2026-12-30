<?php

declare(strict_types=1);

namespace Cosmos\Config\UI\Menu;

use Cosmos\Backend\Application\Menu\MenuProvider;
use Cosmos\Config\Application\Service\StructureBuilder;

final readonly class SettingsSections implements MenuProvider
{
    public function __construct(private StructureBuilder $structure) {}

    public function items(): array
    {
        $items = [];
        foreach ($this->structure->get()->sections() as $id => $section) {
            $items[$id] = [
                'title' => $section->label,
                'route' => 'admin.config.edit',
                'route_parameters' => ['section' => $id],
                'acl' => $section->acl,
            ];
        }

        return $items;
    }
}
