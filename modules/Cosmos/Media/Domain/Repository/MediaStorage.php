<?php

declare(strict_types=1);

namespace Cosmos\Media\Domain\Repository;

use Cosmos\Media\Domain\Model\Media;

interface MediaStorage
{
    public function put(string $sourceFile, string $extension): string;

    public function url(Media $media, ?int $width = null): string;

    public function delete(string $path): void;
}
