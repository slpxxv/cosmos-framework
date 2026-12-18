<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\UI\Grid;

use Cosmos\Backend\UI\Grid\Column;
use Cosmos\Backend\UI\Grid\GridDefinition;
use Cosmos\UrlRewrite\Infrastructure\Persistence\UrlRewriteRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class UrlRewritesGrid extends GridDefinition
{
    public function query(): Builder
    {
        return UrlRewriteRecord::query();
    }

    public function columns(): array
    {
        return [
            Column::make('path', __('Request path'))->sortable()->filter(),
            Column::make('entity_type', __('Shows'))->sortable()->format(
                fn (UrlRewriteRecord $r) => e($r->entity_type === null ? '—' : "{$r->entity_type} #{$r->entity_id}")
            ),
            Column::make('redirect_to', __('Redirects to'))->filter(),
            Column::make('updated_at', __('Updated'))->sortable()->datetime(),
        ];
    }

    public function searchable(): array
    {
        return ['path', 'redirect_to'];
    }

    public function rowUrl(Model $row): ?string
    {
        return route('admin.url-rewrites.edit', $row);
    }
}
