<?php

declare(strict_types=1);

namespace Cosmos\Config\Domain\Model;

final readonly class Scope
{
    public const string DEFAULT = 'default';

    public function __construct(
        public string $type = self::DEFAULT,
        public string $id = '0',
    ) {}

    public static function default(): self
    {
        return new self;
    }

    public function isDefault(): bool
    {
        return $this->type === self::DEFAULT;
    }

    public function key(): string
    {
        return $this->type.':'.$this->id;
    }
}
