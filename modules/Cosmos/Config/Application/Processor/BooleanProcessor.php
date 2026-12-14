<?php

declare(strict_types=1);

namespace Cosmos\Config\Application\Processor;

use Cosmos\Config\Domain\Source\ValueProcessor;
use Cosmos\Config\Domain\Structure\Field;

final class BooleanProcessor implements ValueProcessor
{
    public function beforeSave(mixed $value, Field $field, ?string $current): ?string
    {
        return filter_var($value, FILTER_VALIDATE_BOOL) ? '1' : '0';
    }

    public function afterLoad(?string $stored, Field $field): mixed
    {
        return $stored === '1';
    }
}
