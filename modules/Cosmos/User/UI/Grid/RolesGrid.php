<?php

declare(strict_types=1);

namespace Cosmos\User\UI\Grid;

use Cosmos\Backend\UI\Grid\Column;
use Cosmos\Backend\UI\Grid\GridDefinition;
use Cosmos\User\Infrastructure\Persistence\RoleRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class RolesGrid extends GridDefinition
{
    public function query(): Builder
    {
        return RoleRecord::query()->withCount('users');
    }

    public function columns(): array
    {
        return [
            Column::make('id', 'ID')->sortable()->numeric(),
            Column::make('name', __('Role'))->sortable()->filter(),
            Column::make('all_resources', __('Access'))
                ->badge([1 => [__('All resources'), 'warn'], 0 => [__('Selected resources'), 'off']]),
            Column::make('users_count', __('Users'))->sortable()->numeric(),
            Column::make('updated_at', __('Modified'))->sortable()->datetime(),
        ];
    }

    public function searchable(): array
    {
        return ['name'];
    }

    public function defaultSort(): array
    {
        return ['name', 'asc'];
    }

    public function rowUrl(Model $row): ?string
    {
        return route('admin.roles.edit', $row);
    }
}
