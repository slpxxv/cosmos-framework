<?php

declare(strict_types=1);

namespace Cosmos\Framework\View;

use Cosmos\Framework\View\Theme\ThemeDefinition;
use Cosmos\Framework\View\Theme\ThemeRegistry;
use Cosmos\Framework\View\Theme\ThemeSelector;

final class DesignContext
{
    private Area $area = Area::Frontend;

    /** @var array<string, ThemeDefinition|null> */
    private array $themes = [];

    public function __construct(
        private readonly ThemeRegistry $registry,
        private readonly ThemeSelector $selector,
    ) {}

    public function area(): Area
    {
        return $this->area;
    }

    public function setArea(Area $area): void
    {
        $this->area = $area;
    }

    public function theme(): ?ThemeDefinition
    {
        $key = $this->area->value;
        if (! array_key_exists($key, $this->themes)) {
            $code = $this->selector->select($this->area);
            $themes = $this->registry->forArea($this->area);
            $this->themes[$key] = $code !== null && isset($themes[$code]) ? $themes[$code] : (reset($themes) ?: null);
        }

        return $this->themes[$key];
    }

    public function setTheme(ThemeDefinition $theme): void
    {
        $this->area = $theme->area;
        $this->themes[$theme->area->value] = $theme;
    }

    /** @return list<ThemeDefinition> */
    public function themeChain(): array
    {
        $theme = $this->theme();

        return $theme === null ? [] : $this->registry->chain($theme);
    }
}
