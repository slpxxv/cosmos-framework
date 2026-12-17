<?php

declare(strict_types=1);

namespace Cosmos\Media\Domain\Repository;

use Cosmos\Media\Domain\Model\Media;

interface MediaRepository
{
    public function find(int $id): ?Media;

    public function save(Media $media): Media;

    public function delete(int $id): void;
}
