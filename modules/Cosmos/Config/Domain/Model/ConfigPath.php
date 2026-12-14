<?php

declare(strict_types=1);

namespace Cosmos\Config\Domain\Model;

use Cosmos\Config\Domain\Exception\InvalidConfigPath;
use Stringable;

final readonly class ConfigPath implements Stringable
{
    private const string PATTERN = '#^[a-z][a-z0-9_]*/[a-z][a-z0-9_]*/[a-z][a-z0-9_]*$#';

    public string $section;

    public string $group;

    public string $field;

    public function __construct(public string $value)
    {
        if (! preg_match(self::PATTERN, $value)) {
            throw new InvalidConfigPath(sprintf('"%s" is not a valid setting path (section/group/field).', $value));
        }
        [$this->section, $this->group, $this->field] = explode('/', $value);
    }

    public static function of(string $section, string $group, string $field): self
    {
        return new self("{$section}/{$group}/{$field}");
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
