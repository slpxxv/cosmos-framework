<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\Infrastructure\Persistence;

use Cosmos\UrlRewrite\Domain\Model\UrlRewrite;
use Cosmos\UrlRewrite\Domain\Repository\UrlRewriteRepository;
use Illuminate\Support\Arr;

final class EloquentUrlRewriteRepository implements UrlRewriteRepository
{
    public function find(int $id): ?UrlRewrite
    {
        return $this->toDomain(UrlRewriteRecord::query()->find($id));
    }

    public function findByPath(string $path): ?UrlRewrite
    {
        return $this->toDomain(UrlRewriteRecord::query()->where('path', $path)->first());
    }

    public function findForEntity(string $type, int $entityId): ?UrlRewrite
    {
        return $this->toDomain(UrlRewriteRecord::query()->where('entity_type', $type)->where('entity_id', $entityId)->first());
    }

    public function redirectsTo(string $path): array
    {
        return UrlRewriteRecord::query()->where('redirect_to', $path)->get()
            ->map(fn (UrlRewriteRecord $record) => $this->toDomain($record))->all();
    }

    public function save(UrlRewrite $rewrite): UrlRewrite
    {
        $record = $rewrite->id !== null ? UrlRewriteRecord::query()->findOrFail($rewrite->id) : new UrlRewriteRecord;
        $record->fill(Arr::except($rewrite->snapshot(), 'id'))->save();

        return $this->toDomain($record);
    }

    public function delete(int $id): void
    {
        UrlRewriteRecord::query()->whereKey($id)->delete();
    }

    private function toDomain(?UrlRewriteRecord $record): ?UrlRewrite
    {
        return $record === null ? null : UrlRewrite::fromSnapshot([
            'id' => $record->id,
            'path' => $record->path,
            'entity_type' => $record->entity_type,
            'entity_id' => $record->entity_id,
            'redirect_to' => $record->redirect_to,
            'status' => $record->status,
        ]);
    }
}
