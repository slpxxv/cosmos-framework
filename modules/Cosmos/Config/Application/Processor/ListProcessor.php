<?php

declare(strict_types=1);

namespace Cosmos\Config\Application\Processor;

use Cosmos\Config\Domain\Source\ValueProcessor;
use Cosmos\Config\Domain\Structure\Field;

final class ListProcessor implements ValueProcessor
{
    public function beforeSave(mixed $value, Field $field, ?string $current): ?string
    {
        $items = is_array($value) ? $value : explode(',', (string) $value);
        $items = array_values(array_filter(array_map(trim(...), $items), fn ($v) => $v !== ''));

        return $items === [] ? null : implode(',', $items);
    }

    public function afterLoad(?string $stored, Field $field): mixed
    {
        return $stored === null || $stored === '' ? [] : explode(',', $stored);
    }
}
