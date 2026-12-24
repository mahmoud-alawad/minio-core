<?php

namespace Minio\Collections;

use Illuminate\Database\Eloquent\Model;
use Minio\Collections\Fields\Field;

/**
 * Fluent declaration of a content type. It gets admin CRUD, navigation,
 * permissions and hook points from just this description.
 *
 *   Collection::make('services')
 *       ->label('Services')
 *       ->model(Service::class)
 *       ->fields([Text::make('title')->required(), Image::make('cover')])
 *       ->columns(['title']);
 *
 * Without model() the records live in the generic collection_items table.
 */
class Collection
{
    protected ?string $label = null;

    protected string $icon = 'document';

    protected ?string $uri = null;

    protected ?string $permission = null;

    /** @var class-string<Model>|null */
    protected ?string $model = null;

    /** @var array<int, Field> */
    protected array $fields = [];

    /** @var array<int, string> */
    protected array $columns = [];

    final public function __construct(protected string $key) {}

    public static function make(string $key): static
    {
        return new static($key);
    }

    public function key(): string
    {
        return $this->key;
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function icon(string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function uri(string $uri): static
    {
        $this->uri = $uri;

        return $this;
    }

    /**
     * Permission base: grants are "{base}.view|create|update|delete".
     */
    public function permission(string $permission): static
    {
        $this->permission = $permission;

        return $this;
    }

    /**
     * Store the records in this Eloquent model's own table.
     *
     * @param  class-string<Model>  $model
     */
    public function model(string $model): static
    {
        $this->model = $model;

        return $this;
    }

    /**
     * @param  array<int, Field>  $fields
     */
    public function fields(array $fields): static
    {
        $this->fields = array_merge($this->fields, array_values($fields));

        return $this;
    }

    /**
     * Fields (by name) shown as list columns; the first four by default.
     *
     * @param  array<int, string>  $columns
     */
    public function columns(array $columns): static
    {
        $this->columns = $columns;

        return $this;
    }

    /**
     * The array format of config/admin.php "collections".
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $fields = [];

        foreach ($this->fields as $field) {
            $fields[$field->name()] = $field->toArray();
        }

        $definition = [
            'label' => $this->label ?? ucfirst(str_replace(['-', '_'], ' ', $this->key)),
            'icon' => $this->icon,
            'fields' => $fields,
        ];

        if ($this->uri !== null) {
            $definition['uri'] = $this->uri;
        }

        if ($this->permission !== null) {
            $definition['permission'] = $this->permission;
        }

        if ($this->model !== null) {
            $definition['model'] = $this->model;
        }

        if ($this->columns !== []) {
            $definition['columns'] = collect($this->columns)
                ->mapWithKeys(fn (string $name) => [$name => [
                    'label' => $fields[$name]['label'] ?? ucfirst($name),
                    'searchable' => true,
                    'sortable' => true,
                ]])
                ->all();
        }

        return $definition;
    }
}
