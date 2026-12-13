<?php

declare(strict_types=1);

namespace Cosmos\Backend\UI\Form;

final class FormField
{
    public string $type = 'text';

    /** @var list<mixed> */
    public array $rules = ['nullable'];

    /** @var array<string|int, string> */
    public array $options = [];

    public ?string $comment = null;

    public bool $readonly = false;

    private function __construct(public readonly string $name, public readonly string $label) {}

    public static function make(string $name, string $label): self
    {
        return new self($name, $label);
    }

    /** @param array<string|int, string> $options */
    public function type(string $type, array $options = []): self
    {
        $this->type = $type;
        $this->options = $options;

        return $this;
    }

    /** @param list<mixed> $rules */
    public function rules(array $rules): self
    {
        $this->rules = $rules;

        return $this;
    }

    public function comment(string $comment): self
    {
        $this->comment = $comment;

        return $this;
    }

    public function readonly(bool $readonly = true): self
    {
        $this->readonly = $readonly;

        return $this;
    }

    public function isRequired(): bool
    {
        return in_array('required', $this->rules, true);
    }
}
