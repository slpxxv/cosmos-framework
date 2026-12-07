<?php

declare(strict_types=1);

namespace Cosmos\Framework\View\Layout;

final readonly class MergedLayout
{
    /**
     * @param  list<array<string, mixed>>  $layout
     * @param  list<array<string, mixed>>  $page
     * @param  list<string>  $handles
     */
    public function __construct(
        public array $layout,
        public array $page,
        public ?string $pageLayout,
        public array $handles,
    ) {}
}
