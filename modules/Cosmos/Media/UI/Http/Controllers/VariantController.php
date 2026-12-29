<?php

declare(strict_types=1);

namespace Cosmos\Media\UI\Http\Controllers;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Media\Domain\Repository\MediaRepository;
use Cosmos\Media\Domain\Repository\MediaStorage;
use Cosmos\Media\Domain\Repository\ResizesImages;
use Illuminate\Http\RedirectResponse;

/** Makes a missing resized copy and redirects to it. */
final readonly class VariantController
{
    public function __construct(
        private MediaRepository $media,
        private MediaStorage $storage,
        private CacheManager $cache,
    ) {}

    public function __invoke(int $media, int $width): RedirectResponse
    {
        abort_unless(in_array($width, (array) config('cosmos.media.widths'), true), 404);
        $file = $this->media->find($media) ?? abort(404);

        if ($this->storage instanceof ResizesImages && ! $this->storage->hasVariant($file, $width)) {
            if ($this->storage->createVariants($file, $width) === 0) {
                return new RedirectResponse($this->storage->url($file), 302, ['Cache-Control' => 'no-store']);
            }
            // Pages stored with the address of this route are rendered again with the address of the copy.
            $this->cache->flushTags("media:{$media}");
        }

        return new RedirectResponse($this->storage->url($file, $width), 302, ['Cache-Control' => 'public, max-age=3600']);
    }
}
