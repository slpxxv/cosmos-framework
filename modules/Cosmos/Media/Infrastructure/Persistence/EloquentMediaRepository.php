<?php

declare(strict_types=1);

namespace Cosmos\Media\Infrastructure\Persistence;

use Cosmos\Media\Domain\Model\Media;
use Cosmos\Media\Domain\Repository\MediaRepository;
use Illuminate\Support\Arr;

final class EloquentMediaRepository implements MediaRepository
{
    public function find(int $id): ?Media
    {
        $record = MediaRecord::query()->find($id);

        return $record ? $this->toDomain($record) : null;
    }

    /**
     * @param  list<int>  $ids
     * @return array<int, Media> keyed by ID; unknown IDs are left out
     */
    public function findMany(array $ids): array
    {
        return MediaRecord::query()->findMany($ids)
            ->mapWithKeys(fn (MediaRecord $record) => [(int) $record->id => $this->toDomain($record)])->all();
    }

    public function save(Media $media): Media
    {
        $record = $media->id !== null ? MediaRecord::query()->findOrFail($media->id) : new MediaRecord;
        $record->fill(Arr::except($media->snapshot(), 'id'))->save();

        return $this->toDomain($record);
    }

    public function delete(int $id): void
    {
        MediaRecord::query()->whereKey($id)->delete();
    }

    public function toDomain(MediaRecord $record): Media
    {
        return Media::fromSnapshot([
            'id' => $record->id, 'path' => $record->path, 'name' => $record->name, 'mime' => $record->mime,
            'size' => $record->size, 'width' => $record->width, 'height' => $record->height, 'alt' => (string) $record->alt,
        ]);
    }
}
