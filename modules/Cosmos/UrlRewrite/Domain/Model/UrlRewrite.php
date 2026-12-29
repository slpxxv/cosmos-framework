<?php

declare(strict_types=1);

namespace Cosmos\UrlRewrite\Domain\Model;

use Cosmos\UrlRewrite\Domain\Exception\InvalidUrlRewrite;

final class UrlRewrite
{
    private string $path;

    private ?string $entityType = null;

    private ?int $entityId = null;

    private ?string $redirectTo = null;

    private int $status = 301;

    private function __construct(public readonly ?int $id) {}

    public static function forEntity(string $path, string $type, int $entityId): self
    {
        if (preg_match('/^[a-z0-9_]{1,64}$/', $type) !== 1) {
            throw InvalidUrlRewrite::because('Entity type: lowercase letters, digits and underscores.');
        }
        $rewrite = new self(null);
        $rewrite->path = Path::normalize($path);
        $rewrite->entityType = $type;
        $rewrite->entityId = $entityId;

        return $rewrite;
    }

    public static function redirect(string $path, string $to, int $status = 301): self
    {
        $rewrite = new self(null);
        $rewrite->path = Path::normalize($path);
        $rewrite->redirectTo($to, $status);

        return $rewrite;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function entityType(): ?string
    {
        return $this->entityType;
    }

    public function entityId(): ?int
    {
        return $this->entityId;
    }

    public function target(): ?string
    {
        return $this->redirectTo;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function isRedirect(): bool
    {
        return $this->redirectTo !== null;
    }

    public function moveTo(string $path): void
    {
        $this->path = Path::normalize($path);
    }

    public function redirectTo(string $to, int $status = 301): void
    {
        if (! in_array($status, [301, 302], true)) {
            throw InvalidUrlRewrite::because('Redirect status must be 301 or 302.');
        }
        $to = trim($to);
        if (preg_match('#^https?://[^\s]+$#i', $to) !== 1) {
            $to = trim($to, '/') === '' ? '/' : Path::normalize($to);
        }
        if ($to === $this->path) {
            throw InvalidUrlRewrite::because('A path cannot redirect to itself.');
        }
        $this->redirectTo = $to;
        $this->status = $status;
        $this->entityType = $this->entityId = null;
    }

    /** @return array{id: ?int, path: string, entity_type: ?string, entity_id: ?int, redirect_to: ?string, status: int} */
    public function snapshot(): array
    {
        return [
            'id' => $this->id,
            'path' => $this->path,
            'entity_type' => $this->entityType,
            'entity_id' => $this->entityId,
            'redirect_to' => $this->redirectTo,
            'status' => $this->status,
        ];
    }

    /** @param array{id: ?int, path: string, entity_type: ?string, entity_id: ?int, redirect_to: ?string, status: int} $data */
    public static function fromSnapshot(array $data): self
    {
        $rewrite = new self($data['id']);
        $rewrite->path = $data['path'];
        $rewrite->entityType = $data['entity_type'];
        $rewrite->entityId = $data['entity_id'];
        $rewrite->redirectTo = $data['redirect_to'];
        $rewrite->status = $data['status'];

        return $rewrite;
    }
}
