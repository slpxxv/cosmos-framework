<?php

declare(strict_types=1);

namespace Cosmos\Config\Application\Processor;

use Cosmos\Config\Domain\Source\ValueProcessor;
use Cosmos\Config\Domain\Structure\Field;

final class NumberProcessor implements ValueProcessor
{
    public function beforeSave(mixed $value, Field $field, ?string $current): ?string
    {
        return is_numeric($value) ? (string) $value : null;
    }

    public function afterLoad(?string $stored, Field $field): mixed
    {
        if ($stored === null) {
            return null;
        }

        return str_contains($stored, '.') ? (float) $stored : (int) $stored;
    }
}
