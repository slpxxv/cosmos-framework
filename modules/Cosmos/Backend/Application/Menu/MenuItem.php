<?php

declare(strict_types=1);

namespace Cosmos\Backend\Application\Menu;

final class MenuItem
{
    /** @var array<string, MenuItem> */
    public array $children = [];

    public bool $active = false;

    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly ?string $route = null,
        public readonly ?string $icon = null,
        public readonly int $sort = 0,
        public readonly ?string $acl = null,
        public readonly ?string $parent = null,
    ) {}

    public function url(): ?string
    {
        return $this->route !== null ? route($this->route) : null;
    }

    public function hasChildren(): bool
    {
        return $this->children !== [];
    }
}
