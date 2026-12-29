<?php

declare(strict_types=1);

namespace Cosmos\Media\Domain\Model;

use Cosmos\Media\Domain\Exception\InvalidMedia;

final class Media
{
    public function __construct(
        public readonly ?int $id,
        public readonly string $path,
        private string $name,
        public readonly string $mime,
        public readonly int $size,
        public readonly ?int $width = null,
        public readonly ?int $height = null,
        private string $alt = '',
    ) {
        $this->describe($name, $alt);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function alt(): string
    {
        return $this->alt;
    }

    public function isImage(): bool
    {
        return str_starts_with($this->mime, 'image/');
    }

    public function describe(string $name, string $alt): void
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 191 || mb_strlen($alt) > 255) {
            throw InvalidMedia::because('A file needs a name of up to 191 characters and an alt text of up to 255.');
        }
        $this->name = $name;
        $this->alt = trim($alt);
    }

    /** @return array<string, mixed> */
    public function snapshot(): array
    {
        return [
            'id' => $this->id, 'path' => $this->path, 'name' => $this->name, 'mime' => $this->mime,
            'size' => $this->size, 'width' => $this->width, 'height' => $this->height, 'alt' => $this->alt,
        ];
    }

    /** @param array<string, mixed> $data */
    public static function fromSnapshot(array $data): self
    {
        $media = new \ReflectionClass(self::class)->newInstanceWithoutConstructor();
        foreach (['id', 'path', 'name', 'mime', 'size', 'width', 'height', 'alt'] as $property) {
            $media->{$property} = $data[$property];
        }

        return $media;
    }
}
