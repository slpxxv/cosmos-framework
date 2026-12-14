<?php

declare(strict_types=1);

namespace Cosmos\Config\Domain\Structure;

use Cosmos\Config\Domain\Model\ConfigPath;

final readonly class Field
{
    public const array TYPES = ['text', 'textarea', 'number', 'email', 'url', 'select', 'multiselect', 'radios', 'toggle', 'password'];

    /**
     * @param  list<string|object>  $rules
     * @param  array<string, string|list<string>>  $depends
     */
    public function __construct(
        public string $id,
        public ConfigPath $path,
        public string $label,
        public string $type = 'text',
        public int $sort = 0,
        public string $comment = '',
        public ?string $source = null,
        public ?string $processor = null,
        public array $rules = [],
        public array $depends = [],
        public string $placeholder = '',
        public bool $sensitive = false,
    ) {}

    public function isMultiple(): bool
    {
        return $this->type === 'multiselect';
    }

    public function hasOptions(): bool
    {
        return in_array($this->type, ['select', 'multiselect', 'radios'], true);
    }
}
