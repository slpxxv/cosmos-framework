<?php

declare(strict_types=1);

namespace Cosmos\Config\Domain\Event;

use Cosmos\Config\Domain\Model\Scope;

final readonly class SettingsSaved
{
    /** @param list<string> $changedPaths */
    public function __construct(
        public string $section,
        public Scope $scope,
        public array $changedPaths,
    ) {}
}
