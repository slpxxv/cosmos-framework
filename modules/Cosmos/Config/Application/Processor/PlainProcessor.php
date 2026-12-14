<?php

declare(strict_types=1);

namespace Cosmos\Config\Application\Processor;

use Cosmos\Config\Domain\Source\ValueProcessor;
use Cosmos\Config\Domain\Structure\Field;

class PlainProcessor implements ValueProcessor
{
    public function beforeSave(mixed $value, Field $field, ?string $current): ?string
    {
        return $value === null || $value === '' ? null : (string) $value;
    }

    public function afterLoad(?string $stored, Field $field): mixed
    {
        return $stored;
    }
}
