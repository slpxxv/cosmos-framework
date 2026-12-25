<?php

declare(strict_types=1);

namespace Cosmos\Config\UI\Block;

use Cosmos\Config\Application\Processor\EncryptedProcessor;
use Cosmos\Config\Application\Service\ConfigReader;
use Cosmos\Config\Domain\Model\Scope;
use Cosmos\Config\Domain\Repository\ConfigValueRepository;
use Cosmos\Config\Domain\Structure\Field;
use Cosmos\Config\Domain\Structure\Group;
use Cosmos\Config\Domain\Structure\Section;
use Cosmos\Framework\Config\OptionSource;
use Cosmos\Framework\View\Element\Template;
use Cosmos\Framework\View\FileResolver;
use Cosmos\Framework\View\TemplateEngine;
use Illuminate\Contracts\Container\Container;

final class Form extends Template
{
    /** @var array<string, ?string>|null */
    private ?array $stored = null;

    public function __construct(
        FileResolver $files,
        TemplateEngine $engine,
        private readonly ConfigReader $reader,
        private readonly ConfigValueRepository $repository,
        private readonly Container $container,
    ) {
        parent::__construct($files, $engine);
    }

    public function getSection(): Section
    {
        return $this->pageData('section');
    }

    public function getAction(): string
    {
        return route('admin.config.save', $this->getSection()->id);
    }

    public function inputId(Group $group, Field $field): string
    {
        return 'field-'.$group->id.'-'.$field->id;
    }

    public function inputName(Group $group, Field $field): string
    {
        return "groups[{$group->id}][{$field->id}]".($field->isMultiple() ? '[]' : '');
    }

    public function errorKey(Group $group, Field $field): string
    {
        return "groups.{$group->id}.{$field->id}";
    }

    public function inherits(Field $field): bool
    {
        if (old('_token') !== null) {
            return (bool) old('inherit.'.str_replace('/', '.', substr($field->path->value, strlen($field->path->section) + 1)));
        }

        return ! array_key_exists($field->path->value, $this->stored());
    }

    public function getValue(Group $group, Field $field): mixed
    {
        $old = old($this->errorKey($group, $field));
        if ($old !== null) {
            return $old;
        }

        $value = $this->reader->getValue($field->path->value);
        if ($field->sensitive) {
            return $value !== null && $value !== '' ? EncryptedProcessor::MASK : '';
        }

        return $value;
    }

    public function getDefault(Field $field): string
    {
        if ($field->sensitive) {
            return '';
        }
        $default = $this->reader->defaults()[$field->path->value] ?? null;
        if (is_bool($default)) {
            return $default ? __('Yes') : __('No');
        }
        if ($field->hasOptions() && $default !== null) {
            return (string) ($this->getOptions($field)[$default] ?? $default);
        }

        return is_array($default) ? implode(', ', $default) : (string) $default;
    }

    /** @return array<string|int, string> */
    public function getOptions(Field $field): array
    {
        if ($field->source === null) {
            return [];
        }
        $source = $this->container->make($field->source);

        return $source instanceof OptionSource ? $source->toOptions() : [];
    }

    /** @return array<string, list<string>> */
    public function getDepends(Group $group, Field $field): array
    {
        $map = [];
        foreach ($field->depends as $fieldId => $values) {
            $map['field-'.$group->id.'-'.$fieldId] = array_map(strval(...), (array) $values);
        }

        return $map;
    }

    public function renderField(Group $group, Field $field): string
    {
        $template = 'Cosmos_Config::field/'.match ($field->type) {
            'number', 'email', 'url', 'password' => 'text',
            default => $field->type,
        };

        return $this->engine->render($this->files->template($template), [
            'block' => $this,
            'group' => $group,
            'field' => $field,
            'id' => $this->inputId($group, $field),
            'name' => $this->inputName($group, $field),
            'value' => $this->getValue($group, $field),
            'invalid' => session('errors')?->has($this->errorKey($group, $field)) ?? false,
        ]);
    }

    /** @return array<string, ?string> */
    private function stored(): array
    {
        return $this->stored ??= $this->repository->allIn(Scope::default());
    }
}
