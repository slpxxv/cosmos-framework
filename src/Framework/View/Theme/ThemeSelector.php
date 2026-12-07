<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Theme;

use Cosmos\Framework\View\Area;

interface ThemeSelector
{
    public function select(Area $area): ?string;
}
