<?php

declare(strict_types=1);

namespace Cosmos\Config\Application\Service;

use Cosmos\Config\Application\Processor\ProcessorResolver;
use Cosmos\Config\Domain\Event\SettingsSaved;
use Cosmos\Config\Domain\Model\Scope;
use Cosmos\Config\Domain\Repository\ConfigValueRepository;
use Cosmos\Config\Domain\Repository\SavesManyValues;
use Cosmos\Config\Domain\Structure\Field;
use Cosmos\Config\Domain\Structure\Section;
use Cosmos\Framework\Cache\CacheManager;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Validation\Factory as ValidatorFactory;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final readonly class SaveSettings
{
    public function __construct(
        private StructureBuilder $structure,
        private ConfigValueRepository $repository,
        private ProcessorResolver $processors,
        private ValidatorFactory $validator,
        private CacheManager $cache,
        private Dispatcher $events,
        private ConnectionInterface $db,
        private ConfigReader $reader,
    ) {}

    /**
     * @param  array<string, mixed>  $values
     * @param  list<string>  $inherit
     * @return list<string>
     *
     * @throws ValidationException
     */
    public function handle(string $sectionId, array $values, array $inherit = [], ?Scope $scope = null): array
    {
        $scope ??= Scope::default();
        $section = $this->structure->get()->section($sectionId);
        $fields = $this->fields($section);

        $values = array_intersect_key($values, $fields);
        $values = array_diff_key($values, array_flip($inherit));
        $this->validate($fields, $values);

        $changed = $this->db->transaction(function () use ($fields, $values, $inherit, $scope): array {
            $changed = [];
            $existing = $this->repository->allIn($scope);
            $writes = [];
            foreach ($inherit as $key) {
                if (isset($fields[$key]) && array_key_exists($fields[$key]->path->value, $existing)) {
                    $this->repository->delete($fields[$key]->path, $scope);
                    unset($existing[$fields[$key]->path->value]);
                    $changed[] = $fields[$key]->path->value;
                }
            }

            foreach ($values as $key => $value) {
                $field = $fields[$key];
                $current = $existing[$field->path->value] ?? null;
                $stored = $this->processors->for($field)->beforeSave($value, $field, $current);
                if ($stored !== $current || ! array_key_exists($field->path->value, $existing)) {
                    $writes[$field->path->value] = [$field->path, $stored];
                    $changed[] = $field->path->value;
                }
            }

            if ($this->repository instanceof SavesManyValues) {
                $this->repository->saveMany($scope, array_map(fn (array $write) => $write[1], $writes));
            } else {
                foreach ($writes as [$path, $value]) {
                    $this->repository->save($path, $scope, $value);
                }
            }

            return $changed;
        });

        if ($changed !== []) {
            $this->cache->flush('config');
            $this->reader->forget();
            $this->events->dispatch(new SettingsSaved($sectionId, $scope, $changed));
        }

        return $changed;
    }

    /** @return array<string, Field> */
    private function fields(Section $section): array
    {
        $fields = [];
        foreach ($section->groups as $group) {
            foreach ($group->fields as $field) {
                $fields[$group->id.'/'.$field->id] = $field;
            }
        }

        return $fields;
    }

    /**
     * @param  array<string, Field>  $fields
     * @param  array<string, mixed>  $values
     */
    private function validate(array $fields, array $values): void
    {
        $rules = [];
        $attributes = [];
        $data = [];

        foreach ($values as $key => $value) {
            $field = $fields[$key];
            $name = str_replace('/', '.', $key);
            data_set($data, $name, $value);
            $attributes[$name] = $field->label;
            $rules[$name] = [...$this->typeRules($field), ...$field->rules];
        }

        $this->validator->make($data, $rules, [], $attributes)->validate();
    }

    /** @return list<mixed> */
    private function typeRules(Field $field): array
    {
        $rules = match ($field->type) {
            'number' => ['nullable', 'numeric'],
            'email' => ['nullable', 'email'],
            'url' => ['nullable', 'url'],
            'toggle' => ['boolean'],
            'multiselect' => ['nullable', 'array'],
            default => ['nullable'],
        };

        if ($field->hasOptions() && $field->source !== null) {
            $options = array_map(strval(...), array_keys(app($field->source)->toOptions()));
            if (! $field->isMultiple()) {
                $rules[] = Rule::in($options);
            } else {
                $rules[] = function (string $attribute, mixed $value, \Closure $fail) use ($options, $field): void {
                    if (array_diff(array_map(strval(...), (array) $value), $options) !== []) {
                        $fail(__('The selected :attribute is invalid.', ['attribute' => $field->label]));
                    }
                };
            }
        }

        return $rules;
    }
}
