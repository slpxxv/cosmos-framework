<?php

declare(strict_types=1);

namespace Cosmos\Media\Infrastructure\Storage;

use Cosmos\Media\Domain\Model\Media;
use Cosmos\Media\Domain\Repository\MediaStorage;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;

final readonly class DiskMediaStorage implements MediaStorage
{
    private const string ORIGINALS = 'media/';

    private const string RESIZED = 'media/resized/';

    public function __construct(private Factory $filesystems) {}

    public function put(string $sourceFile, string $extension): string
    {
        $path = self::ORIGINALS.date('Y/m').'/'.Str::random(32).'.'.$extension;
        $this->disk()->put($path, (string) file_get_contents($sourceFile), 'public');

        return $path;
    }

    public function url(Media $media, ?int $width = null): string
    {
        if ($width === null || ! $this->resizable($media, $width)) {
            return $this->disk()->url($media->path);
        }

        $copy = self::RESIZED.$width.'/'.substr($media->path, strlen(self::ORIGINALS));
        if (! $this->disk()->exists($copy)) {
            $resized = $this->resize((string) $this->disk()->get($media->path), $media->mime, $width);
            if ($resized === null) {
                return $this->disk()->url($media->path);
            }
            $this->disk()->put($copy, $resized, 'public');
        }

        return $this->disk()->url($copy);
    }

    public function delete(string $path): void
    {
        $this->disk()->delete($path);
        foreach ((array) config('cosmos.media.widths') as $width) {
            $this->disk()->delete(self::RESIZED.$width.'/'.substr($path, strlen(self::ORIGINALS)));
        }
    }

    private function resizable(Media $media, int $width): bool
    {
        return extension_loaded('gd')
            && in_array($width, (array) config('cosmos.media.widths'), true)
            && in_array($media->mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            && $media->width > $width;
    }

    private function resize(string $content, string $mime, int $width): ?string
    {
        $image = @imagecreatefromstring($content);
        $scaled = $image === false ? false : imagescale($image, $width);
        if ($scaled === false) {
            return null;
        }
        imagesavealpha($scaled, true);

        ob_start();
        match ($mime) {
            'image/jpeg' => imagejpeg($scaled, null, 82),
            'image/webp' => imagewebp($scaled, null, 82),
            default => imagepng($scaled),
        };

        return (string) ob_get_clean();
    }

    private function disk(): Filesystem
    {
        return $this->filesystems->disk((string) config('cosmos.media.disk'));
    }
}
