<?php

declare(strict_types=1);

namespace Cosmos\Theme\Application\Source;

use Cosmos\Framework\View\Area;

final class AdminThemes extends Themes
{
    protected function area(): Area
    {
        return Area::Admin;
    }
}
