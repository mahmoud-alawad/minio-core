<?php

namespace Minio\Collections\Fields;

/**
 * Fluent description of one admin form field. Every field converts to the
 * array format the admin controllers already use, so a collection built with
 * these classes behaves exactly like one declared as an array.
 *
 *   Text::make('title')->label('Title')->required()->width(50)
 */
abstract class Field
{
    protected string $type;

    protected ?string $label = null;

    protected bool $required = false;

    /** @var array<int, string> */
    protected array $rules = [];

    /** @var array<string, mixed> */
    protected array $attributes = [];

    final public function __construct(protected string $name) {}

    public static function make(string $name): static
    {
        return new static($name);
    }

    public function name(): string
    {
        return $this->name;
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function required(bool $required = true): static
    {
        $this->required = $required;

        return $this;
    }

    /**
     * Extra validation rules, added after the type's default ones.
     *
     * @param  array<int, string>  $rules
     */
    public function rules(array $rules): static
    {
        $this->rules = $rules;

        return $this;
    }

    public function placeholder(string $placeholder): static
    {
        return $this->set('placeholder', $placeholder);
    }

    public function help(string $help): static
    {
        return $this->set('description', $help);
    }

    public function default(mixed $value): static
    {
        return $this->set('default_value', $value);
    }

    /**
     * Column width in percent (25, 33, 50, 66, 75 or 100).
     */
    public function width(int $width): static
    {
        return $this->set('width', $width);
    }

    public function translatable(bool $translatable = true): static
    {
        return $this->set('translatable', $translatable);
    }

    /**
     * Only users holding this permission see and can write the field.
     */
    public function permission(string $permission): static
    {
        return $this->set('permission', $permission);
    }

    protected function set(string $key, mixed $value): static
    {
        $this->attributes[$key] = $value;

        return $this;
    }

    /**
     * Validation rules every field of this type gets by default.
     *
     * @return array<int, string>
     */
    protected function defaultRules(): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'label' => $this->label ?? ucfirst(str_replace('_', ' ', $this->name)),
            'rules' => array_values(array_unique([
                $this->required ? 'required' : 'nullable',
                ...$this->defaultRules(),
                ...$this->rules,
            ])),
        ] + $this->attributes;
    }
}
