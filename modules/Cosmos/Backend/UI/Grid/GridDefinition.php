<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Grid;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

abstract class GridDefinition
{
    abstract public function query(): Builder;

    /** @return list<Column> */
    abstract public function columns(): array;

    public function searchable(): array
    {
        return [];
    }

    /** @return array{0: string, 1: 'asc'|'desc'} */
    public function defaultSort(): array
    {
        return ['id', 'desc'];
    }

    public function perPage(): int
    {
        return 20;
    }

    public function rowUrl(Model $row): ?string
    {
        return null;
    }

    /** @return list<array{label: string, url: string}> */
    public function rowActions(Model $row): array
    {
        return [];
    }

    public function emptyText(): string
    {
        return __('No records match the current filters.');
    }
}
