<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Form;

use Cosmos\Framework\Module\ModuleRegistry;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidatorFactory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use LogicException;

final readonly class FormHandler
{
    public function __construct(
        private ModuleRegistry $modules,
        private Container $container,
        private ValidatorFactory $validator,
        private ConnectionInterface $db,
    ) {}

    /** @return list<FormField> */
    public function fields(FormDefinition $form, ?int $id): array
    {
        $fields = $form->fields($id);
        foreach ($this->extensions($form) as $extension) {
            $fields = $extension->fields($fields, $id);
        }

        $names = array_map(fn (FormField $field) => $field->name, $fields);
        if (count($names) !== count(array_unique($names))) {
            throw new LogicException(sprintf('Form "%s" declares a field twice: %s.', $form->id(), implode(', ', $names)));
        }

        return $fields;
    }

    /** @return array<string, mixed> */
    public function values(FormDefinition $form, ?int $id): array
    {
        $values = $form->load($id);
        foreach ($this->extensions($form) as $extension) {
            $values += $extension->load($id);
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     * @throws \DomainException
     */
    public function submit(FormDefinition $form, ?int $id, array $input): int
    {
        $rules = [];
        $labels = [];
        $stored = $this->values($form, $id);

        foreach ($this->fields($form, $id) as $field) {
            $labels[$field->name] = $field->label;
            if ($field->readonly) {
                $input[$field->name] = $stored[$field->name] ?? null;
                $rules[$field->name] = ['nullable'];

                continue;
            }
            $rules[$field->name] = match ($field->type) {
                'toggle' => ['required', 'boolean'],
                'number' => [...$field->rules, 'numeric'],
                'select' => [...$field->rules, Rule::in(array_map(strval(...), array_keys($field->options)))],
                'multiselect' => [...$field->rules, 'array'],
                default => $field->rules,
            };
            if ($field->type === 'multiselect') {
                $input[$field->name] ??= [];
                $rules[$field->name.'.*'] = [Rule::in(array_map(strval(...), array_keys($field->options)))];
            }
        }

        $data = $this->validator->make($input, $rules, [], $labels)->validate();
        $own = array_flip(array_map(fn (FormField $field) => $field->name, $form->fields($id)));

        return $this->db->transaction(function () use ($form, $id, $data, $own): int {
            $saved = $form->save($id, array_intersect_key($data, $own));
            foreach ($this->extensions($form) as $extension) {
                $extension->save($saved, $data);
            }

            return $saved;
        });
    }

    /** @return list<FormExtension> */
    private function extensions(FormDefinition $form): array
    {
        $extensions = [];
        foreach ($this->modules->collect('forms.php') as $forms) {
            foreach ($forms[$form::class] ?? [] as $class) {
                $extensions[] = $this->container->make($class);
            }
        }

        return $extensions;
    }
}
