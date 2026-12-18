<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\Domain\Repository;

use Cosmos\UrlRewrite\Domain\Model\UrlRewrite;

interface UrlRewriteRepository
{
    public function find(int $id): ?UrlRewrite;

    public function findByPath(string $path): ?UrlRewrite;

    public function findForEntity(string $type, int $entityId): ?UrlRewrite;

    /** @return list<UrlRewrite> */
    public function redirectsTo(string $path): array;

    public function save(UrlRewrite $rewrite): UrlRewrite;

    public function delete(int $id): void;
}
