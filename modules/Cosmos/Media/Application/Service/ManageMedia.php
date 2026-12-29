<?php

declare(strict_types=1);

namespace Cosmos\Media\Application\Service;

use Cosmos\Framework\Cache\CacheManager;
use Cosmos\Media\Domain\Exception\InvalidMedia;
use Cosmos\Media\Domain\Model\Media;
use Cosmos\Media\Domain\Repository\MediaRepository;
use Cosmos\Media\Domain\Repository\MediaStorage;

final readonly class ManageMedia
{
    public function __construct(
        private MediaRepository $media,
        private MediaStorage $storage,
        private CacheManager $cache,
    ) {}

    public function describe(int $id, string $name, string $alt): Media
    {
        $media = $this->media->find($id) ?? throw InvalidMedia::because('File not found.');
        $media->describe($name, $alt);
        $saved = $this->media->save($media);
        $this->cache->flushTags("media:{$id}");

        return $saved;
    }

    public function delete(int $id): void
    {
        $media = $this->media->find($id);
        if ($media === null) {
            return;
        }
        $this->media->delete($id);
        $this->storage->delete($media->path);
        $this->cache->flushTags("media:{$id}");
    }
}
