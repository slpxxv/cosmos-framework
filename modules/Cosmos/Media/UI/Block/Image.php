<?php

declare(strict_types=1);

namespace Cosmos\Media\UI\Block;

use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;
use Cosmos\Media\Domain\Model\Media;
use Cosmos\Media\Domain\Repository\MediaRepository;
use Cosmos\Media\Domain\Repository\MediaStorage;

final class Image extends Template
{
    public function __construct(
        FileResolver $files,
        TemplateEngine $engine,
        private readonly MediaRepository $media,
        private readonly MediaStorage $storage,
    ) {
        parent::__construct($files, $engine);
        $this->template = 'Cosmos_Media::image';
    }

    public function getCacheTags(): array
    {
        $id = (int) $this->getData('media_id');

        return [...parent::getCacheTags(), ...($id ? ["media:{$id}"] : [])];
    }

    protected function beforeToHtml(): void
    {
        $id = (int) $this->getData('media_id');
        // A caller that draws many images passes the file it has already read.
        $media = $this->getData('media');
        if (! $media instanceof Media || $media->id !== $id) {
            $media = $this->media->find($id);
        }
        $this->setData('image', $media?->isImage() ? $this->describe($media) : null);
    }

    /** @return array<string, mixed> */
    private function describe(Media $media): array
    {
        $sources = [];
        foreach ((array) config('cosmos.media.widths') as $width) {
            if ($width < $media->width) {
                $sources[] = $this->storage->url($media, $width)." {$width}w";
            }
        }
        $sources[] = $this->storage->url($media)." {$media->width}w";

        return [
            'src' => $this->storage->url($media),
            'srcset' => implode(', ', $sources),
            'sizes' => (string) $this->getData('sizes', '100vw'),
            'width' => $media->width,
            'height' => $media->height,
            'alt' => $media->alt(),
            'lazy' => (bool) $this->getData('lazy', true),
        ];
    }
}
