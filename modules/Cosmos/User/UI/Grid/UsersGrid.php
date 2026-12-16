<?php

declare(strict_types=1);

namespace Cosmos\User\UI\Grid;

use Cosmos\Backend\UI\Grid\Column;
use Cosmos\Backend\UI\Grid\GridDefinition;
use Cosmos\User\Infrastructure\Persistence\AdminUserRecord;
use Cosmos\User\Infrastructure\Persistence\RoleRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class UsersGrid extends GridDefinition
{
    public function query(): Builder
    {
        return AdminUserRecord::query()->with('role');
    }

    public function columns(): array
    {
        return [
            Column::make('id', 'ID')->sortable()->numeric(),
            Column::make('name', __('Name'))->sortable()->filter(),
            Column::make('email', __('Email'))->sortable()->filter(),
            Column::make('role_id', __('Role'))
                ->filter('select', RoleRecord::query()->orderBy('name')->pluck('name', 'id')->all())
                ->format(fn (AdminUserRecord $u) => e($u->role?->name ?? '—')),
            Column::make('is_active', __('Status'))->sortable()
                ->filter('select', ['1' => __('Active'), '0' => __('Inactive')])
                ->badge([1 => [__('Active'), 'ok'], 0 => [__('Inactive'), 'off']]),
            Column::make('last_login_at', __('Last sign-in'))->sortable()->datetime(),
        ];
    }

    public function searchable(): array
    {
        return ['name', 'email'];
    }

    public function rowUrl(Model $row): ?string
    {
        return route('admin.users.edit', $row);
    }

    public function emptyText(): string
    {
        return __('No users match the current filters.');
    }
}
