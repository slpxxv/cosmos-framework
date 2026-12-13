<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Form;

abstract class FormDefinition
{
    abstract public function id(): string;

    abstract public function title(): string;

    /** @return list<FormField> */
    abstract public function fields(?int $id): array;

    /** @return array<string, mixed> */
    abstract public function load(?int $id): array;

    /** @param array<string, mixed> $data */
    abstract public function save(?int $id, array $data): int;
}
