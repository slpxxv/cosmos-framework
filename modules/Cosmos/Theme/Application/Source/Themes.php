<?php

declare(strict_types=1);

namespace Cosmos\Theme\Application\Source;

use Cosmos\Framework\Config\OptionSource;
use Cosmos\Framework\View\Area;
use Cosmos\Framework\View\Theme\ThemeRegistry;

abstract class Themes implements OptionSource
{
    public function __construct(private readonly ThemeRegistry $themes) {}

    abstract protected function area(): Area;

    public function toOptions(): array
    {
        $options = [];
        foreach ($this->themes->forArea($this->area()) as $theme) {
            $options[$theme->code] = $theme->title.($theme->parent ? " ({$theme->code} ← {$theme->parent})" : " ({$theme->code})");
        }

        return $options;
    }
}
