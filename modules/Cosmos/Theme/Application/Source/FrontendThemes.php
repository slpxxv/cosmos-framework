<?php

declare(strict_types=1);

namespace Cosmos\Theme\Application\Source;

use Cosmos\Framework\View\Area;

final class FrontendThemes extends Themes
{
    protected function area(): Area
    {
        return Area::Frontend;
    }
}
