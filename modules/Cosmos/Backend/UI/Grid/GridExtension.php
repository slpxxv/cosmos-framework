<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Grid;

use Illuminate\Database\Eloquent\Builder;

interface GridExtension
{
    public function query(Builder $query): Builder;

    /**
     * @param  list<Column>  $columns
     * @return list<Column>
     */
    public function columns(array $columns): array;
}
