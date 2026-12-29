<?php

declare(strict_types=1);

namespace Cosmos\Media\Domain\Repository;

use Cosmos\Media\Domain\Model\Media;

/**
 * A storage that keeps resized copies of images.
 */
interface ResizesImages
{
    public function hasVariant(Media $media, int $width): bool;

    /** @return int number of copies made now; widths that have one or cannot be made are skipped */
    public function createVariants(Media $media, int ...$widths): int;
}
