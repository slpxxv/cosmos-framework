<?php

declare(strict_types=1);

namespace Cosmos\Media\Application\Service;

use Cosmos\Media\Domain\Exception\InvalidMedia;
use Cosmos\Media\Domain\Model\Media;
use Cosmos\Media\Domain\Repository\MediaRepository;
use Cosmos\Media\Domain\Repository\MediaStorage;
use Cosmos\Media\Domain\Repository\ResizesImages;
use Throwable;

final readonly class UploadMedia
{
    private const array TYPES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'application/pdf' => 'pdf',
    ];

    private const int MAX_PIXELS = 36_000_000;

    public function __construct(private MediaRepository $media, private MediaStorage $storage) {}

    public function handle(string $sourceFile, string $originalName, string $alt = ''): Media
    {
        $mime = (string) new \finfo(FILEINFO_MIME_TYPE)->file($sourceFile);
        $extension = self::TYPES[$mime] ?? throw InvalidMedia::because('Only JPEG, PNG, WebP, GIF and PDF files can be uploaded.');
        $size = (int) filesize($sourceFile);
        if ($size > (int) config('cosmos.media.max_bytes')) {
            throw InvalidMedia::because('The file is too large.');
        }

        $width = $height = null;
        if (str_starts_with($mime, 'image/')) {
            [$width, $height] = getimagesize($sourceFile) ?: throw InvalidMedia::because('The image is damaged.');
            if ($width * $height > self::MAX_PIXELS) {
                throw InvalidMedia::because('The image has too many pixels (limit: 36 megapixels).');
            }
        }

        $name = mb_substr(basename($originalName), 0, 191);
        new Media(null, '-', $name, $mime, $size, $width, $height, $alt);

        $path = $this->storage->put($sourceFile, $extension);

        $media = $this->media->save(new Media(null, $path, $name, $mime, $size, $width, $height, $alt));
        if ($width !== null && $this->storage instanceof ResizesImages) {
            try {
                $this->storage->createVariants($media, ...array_map(intval(...), (array) config('cosmos.media.widths')));
            } catch (Throwable $e) {
                // The file is stored; a missing copy is made when it is first requested.
                report($e);
            }
        }

        return $media;
    }
}
