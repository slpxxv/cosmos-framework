<?php

declare(strict_types=1);

namespace Cosmos\Config\UI\Block;

use Cosmos\Config\Domain\Structure\Section;
use Cosmos\Config\Domain\Structure\Tab;
use Cosmos\Framework\View\Element\Template;

final class Tabs extends Template
{
    /** @return array<string, Tab> */
    public function getTabs(): array
    {
        return $this->pageData('structure')->tabs;
    }

    public function isCurrent(Section $section): bool
    {
        return $this->pageData('section')->id === $section->id;
    }
}
