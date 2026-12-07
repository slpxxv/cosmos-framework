<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Theme;

use Cosmos\Framework\View\Area;

final readonly class ThemeDefinition
{
    public function __construct(
        public Area $area,
        public string $code,
        public string $title,
        public string $path,
        public ?string $parent = null,
    ) {}

    public function vendor(): string
    {
        return explode('/', $this->code, 2)[0];
    }

    public function name(): string
    {
        return explode('/', $this->code, 2)[1];
    }

    public function path(string $relative = ''): string
    {
        return $relative === '' ? $this->path : $this->path.'/'.ltrim($relative, '/');
    }
}
