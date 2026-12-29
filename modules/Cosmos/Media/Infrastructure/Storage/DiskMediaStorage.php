<?php

declare(strict_types=1);

namespace Cosmos\Media\Infrastructure\Storage;

use Cosmos\Media\Domain\Model\Media;
use Cosmos\Media\Domain\Repository\MediaStorage;
use Cosmos\Media\Domain\Repository\ResizesImages;
use Illuminate\Contracts\Filesystem\Factory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

final readonly class DiskMediaStorage implements MediaStorage, ResizesImages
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

    /**
     * A copy that does not exist yet is not made here: the address points to the route that makes it,
     * so that rendering a page never resizes images.
     */
    public function url(Media $media, ?int $width = null): string
    {
        if ($width === null || ! $this->resizable($media, $width)) {
            return $this->disk()->url($media->path);
        }

        $copy = $this->copy($media->path, $width);
        if ($this->disk()->exists($copy)) {
            return $this->disk()->url($copy);
        }

        // Routes cached before an update do not know the route yet.
        if ($media->id !== null && Route::has('cosmos.media.variant')) {
            return rtrim((string) config('app.url'), '/').route('cosmos.media.variant', [$media->id, $width], false);
        }

        return $this->disk()->url($this->createVariants($media, $width) === 1 ? $copy : $media->path);
    }

    public function hasVariant(Media $media, int $width): bool
    {
        return $this->resizable($media, $width) && $this->disk()->exists($this->copy($media->path, $width));
    }

    public function createVariants(Media $media, int ...$widths): int
    {
        $missing = array_filter($widths, fn (int $width) => $this->resizable($media, $width) && ! $this->disk()->exists($this->copy($media->path, $width)));
        if ($missing === [] || ! $this->fitsInMemory($media)) {
            return 0;
        }

        $image = @imagecreatefromstring((string) $this->disk()->get($media->path));
        if ($image === false) {
            return 0;
        }

        $made = 0;
        foreach ($missing as $width) {
            $resized = $this->resize($image, $media->mime, $width);
            if ($resized !== null) {
                $this->disk()->put($this->copy($media->path, $width), $resized, 'public');
                $made++;
            }
        }

        return $made;
    }

    public function delete(string $path): void
    {
        $this->disk()->delete($path);
        foreach ((array) config('cosmos.media.widths') as $width) {
            $this->disk()->delete($this->copy($path, (int) $width));
        }
    }

    private function resizable(Media $media, int $width): bool
    {
        return extension_loaded('gd')
            && in_array($width, (array) config('cosmos.media.widths'), true)
            && in_array($media->mime, ['image/jpeg', 'image/png', 'image/webp'], true)
            && $media->width > $width;
    }

    private function copy(string $path, int $width): string
    {
        return self::RESIZED.$width.'/'.substr($path, strlen(self::ORIGINALS));
    }

    /** A decoded image takes about 5 bytes per pixel; running out of memory cannot be caught. */
    private function fitsInMemory(Media $media): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit <= 0 || memory_get_usage() + (int) $media->width * (int) $media->height * 5 < $limit;
    }

    private function resize(\GdImage $image, string $mime, int $width): ?string
    {
        $scaled = imagescale($image, $width);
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
