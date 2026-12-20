<?php

declare(strict_types=1);

namespace Acme\GridExt;

use Cosmos\Backend\UI\Grid\Column;
use Cosmos\Backend\UI\Grid\GridExtension;
use Illuminate\Database\Eloquent\Builder;

final class IdColumn implements GridExtension
{
    public function query(Builder $query): Builder
    {
        return $query;
    }

    public function columns(array $columns): array
    {
        return [...$columns, Column::make('external_ref', 'External reference')];
    }
}
