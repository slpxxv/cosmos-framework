<?php

declare(strict_types=1);

namespace Cosmos\Config\Application\Source;

use Cosmos\Framework\Config\OptionSource;

final class YesNo implements OptionSource
{
    public function toOptions(): array
    {
        return ['1' => __('Yes'), '0' => __('No')];
    }
}
