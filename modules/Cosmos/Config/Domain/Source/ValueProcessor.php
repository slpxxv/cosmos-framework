<?php

declare(strict_types=1);

namespace Cosmos\Config\Domain\Source;

use Cosmos\Config\Domain\Structure\Field;

interface ValueProcessor
{
    public function beforeSave(mixed $value, Field $field, ?string $current): ?string;

    public function afterLoad(?string $stored, Field $field): mixed;
}
