<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Form;

interface FormExtension
{
    /**
     * @param  list<FormField>  $fields
     * @return list<FormField>
     */
    public function fields(array $fields, ?int $id): array;

    /** @return array<string, mixed> */
    public function load(?int $id): array;

    /** @param array<string, mixed> $data */
    public function save(int $id, array $data): void;
}
