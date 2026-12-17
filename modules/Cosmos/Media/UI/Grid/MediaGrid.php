<?php

declare(strict_types=1);

namespace Cosmos\Media\UI\Grid;

use Cosmos\Backend\UI\Grid\Column;
use Cosmos\Backend\UI\Grid\GridDefinition;
use Cosmos\Media\Domain\Repository\MediaStorage;
use Cosmos\Media\Infrastructure\Persistence\EloquentMediaRepository;
use Cosmos\Media\Infrastructure\Persistence\MediaRecord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Number;

final class MediaGrid extends GridDefinition
{
    public function __construct(
        private readonly MediaStorage $storage,
        private readonly EloquentMediaRepository $repository,
    ) {}

    public function query(): Builder
    {
        return MediaRecord::query();
    }

    public function columns(): array
    {
        return [
            Column::make('path', __('Preview'))->format(function (MediaRecord $record): string {
                $media = $this->repository->toDomain($record);
                $url = e($this->storage->url($media, 320));

                return $media->isImage()
                    ? '<img src="'.$url.'" alt="" width="64" height="48" style="object-fit:cover" loading="lazy">'
                    : '<a href="'.$url.'" target="_blank" rel="noopener">PDF</a>';
            }),
            Column::make('name', __('Name'))->sortable()->filter(),
            Column::make('size', __('Size'))->sortable()->numeric()->format(fn (MediaRecord $r) => e((string) Number::fileSize($r->size))),
            Column::make('created_at', __('Uploaded'))->sortable()->datetime(),
        ];
    }

    public function searchable(): array
    {
        return ['name', 'alt'];
    }

    public function rowUrl(Model $row): ?string
    {
        return route('admin.media.edit', $row);
    }
}
