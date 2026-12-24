<?php

namespace Minio\Services\Admin;

use BackedEnum;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Stringable;

/**
 * Turns the data the CRUD controllers already prepare for their Blade views
 * (columns, fields, items, custom-field values) into plain JSON for the
 * React admin.
 *
 * The value-resolution rules (translations, custom fields, defaults, never
 * exposing a password hash) mirror admin/edit.blade.php, so the Blade and
 * the React admin behave the same on the same endpoints.
 */
class AdminApiPresenter
{
    /**
     * Field-definition keys that are server-side only and never sent out.
     *
     * @var array<int, string>
     */
    private const SERVER_ONLY_KEYS = ['rules', 'item_rules', 'messages', 'model', 'value'];

    /**
     * @param  array<string, mixed>  $viewData  AdminController::viewData()
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    public function list(array $viewData, LengthAwarePaginator $items, array $query): array
    {
        $columns = $this->columns((array) $viewData['columns']);

        return [
            'title' => $viewData['title'],
            'resource' => $this->resource($viewData),
            'abilities' => $this->abilities($viewData['permissionBase'] ?? null, (bool) ($viewData['duplicable'] ?? false), (bool) ($viewData['readOnly'] ?? false)),
            'columns' => array_values($columns),
            'filters' => array_values(array_filter(
                $columns,
                static fn (array $column): bool => $column['filterable'],
            )),
            'rows' => $items->getCollection()
                ->map(fn (Model $item): array => $this->row($item, $columns))
                ->values()
                ->all(),
            'meta' => [
                'page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
                'per_page_options' => array_values((array) config('cms.pagination.options', [15, 25, 50, 100])),
            ],
            'query' => $query,
        ];
    }

    /**
     * @param  array<string, mixed>  $viewData  AdminController::viewData()
     * @return array<string, mixed>
     */
    public function form(array $viewData, ?Model $item = null): array
    {
        $fields = (array) $viewData['fields'];
        $customFieldValues = (array) ($viewData['customFieldValues'] ?? []);
        $locales = (array) ($viewData['locales'] ?? []);

        $entries = [];
        $values = [];

        foreach ($fields as $name => $field) {
            $field = (array) $field;
            $entries[] = $this->field((string) $name, $field);
            $values[$name] = $this->value((string) $name, $field, $item, $customFieldValues, $locales);
        }

        return [
            'title' => $viewData['title'],
            'mode' => $item?->exists ? 'edit' : 'create',
            'id' => $item?->exists ? $item->getKey() : null,
            'resource' => $this->resource($viewData),
            'abilities' => $this->abilities($viewData['permissionBase'] ?? null, (bool) ($viewData['duplicable'] ?? false), (bool) ($viewData['readOnly'] ?? false)),
            'fields' => $entries,
            'values' => $values,
            'locale' => $viewData['locale'] ?? app()->getLocale(),
            'locales' => $locales,
            'nested' => $viewData['nested'] ?? null,
            'timestamps' => $item?->exists ? [
                'created_at' => $this->iso($item->getAttribute('created_at')),
                'updated_at' => $this->iso($item->getAttribute('updated_at')),
            ] : null,
        ];
    }

    /**
     * The field rows nested under a form, a block type or a field group.
     *
     * @param  iterable<Model>  $rows
     * @return array{base: string, rows: array<int, array<string, mixed>>}
     */
    public function nestedRows(string $routeName, Model $parent, iterable $rows): array
    {
        $out = [];

        foreach ($rows as $row) {
            $out[] = [
                'id' => $row->getKey(),
                'name' => (string) $row->getAttribute('name'),
                'label' => (string) $row->getAttribute('label'),
                'type' => (string) $row->getAttribute('type'),
                'required' => (bool) $row->getAttribute('required'),
            ];
        }

        return [
            'base' => route($routeName.'.store', [$parent], false),
            'rows' => $out,
        ];
    }

    /**
     * A single settings-style form (profile, mail settings): fields and values
     * are given directly, there is no resource to create or delete.
     *
     * @param  array<string, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $values
     * @param  array<int, array{label: string, url: string, method?: string}>  $actions
     * @return array<string, mixed>
     */
    public function singleton(string $title, array $fields, array $values, array $actions = []): array
    {
        $entries = [];

        foreach ($fields as $name => $field) {
            foreach (['label', 'placeholder', 'description', 'help'] as $key) {
                if (isset($field[$key]) && is_string($field[$key])) {
                    $field[$key] = __($field[$key]);
                }
            }

            $entries[] = $this->field((string) $name, $field);
        }

        return [
            'title' => $title,
            'mode' => 'edit',
            'id' => null,
            'resource' => ['name' => '', 'uri' => '', 'permission' => null],
            'abilities' => ['view' => true, 'create' => false, 'update' => true, 'delete' => false],
            'fields' => $entries,
            'values' => $values,
            'locale' => app()->getLocale(),
            'locales' => [],
            'timestamps' => null,
            'actions' => $actions,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | List
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, mixed>  $columns
     * @return array<string, array<string, mixed>>
     */
    private function columns(array $columns): array
    {
        $out = [];

        foreach ($columns as $name => $config) {
            $config = is_array($config) ? $config : ['label' => $config];
            $filter = (array) ($config['filter'] ?? []);

            $out[$name] = [
                'name' => (string) $name,
                'label' => (string) ($config['label'] ?? Str::headline((string) $name)),
                'type' => (string) ($config['type'] ?? 'text'),
                'sortable' => (bool) ($config['sortable'] ?? false),
                'searchable' => (bool) ($config['searchable'] ?? false),
                'filterable' => (bool) ($config['filterable'] ?? false),
                'indent' => (bool) ($config['indent'] ?? false),
                'filter' => [
                    'type' => (string) ($filter['type'] ?? 'select'),
                    'options' => $this->options((array) ($filter['options'] ?? [])),
                ],
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, array<string, mixed>>  $columns
     * @return array<string, mixed>
     */
    private function row(Model $item, array $columns): array
    {
        $cells = [];

        foreach ($columns as $name => $column) {
            $cells[$name] = $this->cell(data_get($item, $name), $column['type']);
        }

        return [
            'id' => $item->getKey(),
            'depth' => isset($item->depth) ? (int) $item->depth : 0,
            'cells' => $cells,
        ];
    }

    private function cell(mixed $value, string $type): mixed
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        return match ($type) {
            'boolean' => (bool) $value,
            'image' => is_string($value) && $value !== '' ? media_url($value) : null,
            'date' => $value instanceof CarbonInterface
                ? $value->format((string) config('cms.date_format', 'd/m/Y'))
                : null,
            'datetime' => $value instanceof CarbonInterface
                ? $value->format((string) config('cms.datetime_format', 'd/m/Y H:i'))
                : null,
            default => $this->scalar($value),
        };
    }

    private function scalar(mixed $value): string|int|float|bool|null
    {
        return match (true) {
            $value === null, is_scalar($value) => $value,
            $value instanceof Stringable => (string) $value,
            default => null,
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Form
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    private function field(string $name, array $field): array
    {
        $type = (string) ($field['type'] ?? 'text');
        $translatable = ($field['translatable'] ?? false) === true;

        // "value", "label_column" and "group_by" describe how relation options
        // are read on the server; the React side only gets the ready-made
        // options (see relation_options below).
        $out = $this->plain($field);
        unset($out['label_column'], $out['group_by']);

        $width = $field['width'] ?? 100;

        $out = [
            ...$out,
            'name' => $name,
            'type' => $type,
            'input_type' => $translatable ? ($field['input_type'] ?? $type) : $type,
            'translatable' => $translatable,
            'required' => $this->isRequired($field),
            'tab' => (string) ($field['tab'] ?? 'general'),
            'width' => in_array($width, [25, 33, 50, 75, 100], true) ? $width : 100,
            'sidebar' => ($field['sidebar'] ?? false) === true,
            'panel' => isset($field['panel']) && $field['panel'] !== '' ? (string) $field['panel'] : null,
            'options' => $this->options((array) ($field['options'] ?? [])),
        ];

        if ($type === 'relationship-checkboxes') {
            $out['relation_options'] = $this->relationOptions($field);
        }

        if (is_array($field['subfields'] ?? null)) {
            $out['subfields'] = $this->nested($field['subfields']);
        }

        if (is_array($field['block_types'] ?? null)) {
            $out['block_types'] = array_values(array_map(fn ($blockType) => [
                'key' => (string) $blockType['key'],
                'label' => (string) ($blockType['label'] ?? $blockType['key']),
                'fields' => $this->nested((array) ($blockType['fields'] ?? [])),
            ], $field['block_types']));
        }

        return $out;
    }

    /**
     * Field definitions nested in a repeater or a content block: unlike the
     * top-level fields they have not been translated yet.
     *
     * @param  array<string, mixed>  $definitions
     * @return array<int, array<string, mixed>>
     */
    private function nested(array $definitions): array
    {
        $entries = [];

        foreach ($definitions as $name => $definition) {
            $definition = (array) $definition;

            foreach (['label', 'placeholder', 'description', 'help'] as $key) {
                if (isset($definition[$key]) && is_string($definition[$key])) {
                    $definition[$key] = __($definition[$key]);
                }
            }

            $entries[] = $this->field((string) $name, $definition);
        }

        return $entries;
    }

    /**
     * Keeps only JSON-safe definition keys: scalars and arrays of them.
     * Closures, objects and rule definitions stay on the server.
     *
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    private function plain(array $field): array
    {
        $out = [];

        foreach ($field as $key => $value) {
            if (in_array($key, self::SERVER_ONLY_KEYS, true)) {
                continue;
            }

            if ($this->isPlain($value)) {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    private function isPlain(mixed $value): bool
    {
        if ($value === null || is_scalar($value)) {
            return true;
        }

        if (! is_array($value)) {
            return false;
        }

        foreach ($value as $item) {
            if ($item instanceof Closure || (is_object($item))) {
                return false;
            }

            if (is_array($item) && ! $this->isPlain($item)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $field
     */
    private function isRequired(array $field): bool
    {
        if (! empty($field['required'])) {
            return true;
        }

        $rules = $field['rules'] ?? [];
        $rules = is_string($rules) ? explode('|', $rules) : (array) $rules;

        return in_array('required', $rules, true);
    }

    /**
     * Select options as an ordered list, so JSON keeps the declared order
     * (integer-like keys would otherwise be re-sorted by JS objects).
     *
     * @param  array<int|string, mixed>  $options
     * @return array<int, array{value: string, label: string}>
     */
    private function options(array $options): array
    {
        $out = [];

        foreach ($options as $value => $label) {
            if (is_array($label)) {
                continue;
            }

            $out[] = ['value' => (string) $value, 'label' => __((string) $label)];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, array{value: string, label: string, group: string|null}>
     */
    private function relationOptions(array $field): array
    {
        $modelClass = $field['model'] ?? null;

        if (! is_string($modelClass) || ! class_exists($modelClass)) {
            return [];
        }

        $valueColumn = (string) ($field['value'] ?? 'id');
        $labelColumn = (string) ($field['label_column'] ?? 'name');
        $groupColumn = $field['group_by'] ?? null;

        $query = $modelClass::query();

        if ($groupColumn) {
            $query->orderBy($groupColumn);
        }

        return $query->orderBy($labelColumn)->get()
            ->map(static fn (Model $option): array => [
                'value' => (string) data_get($option, $valueColumn),
                'label' => (string) data_get($option, $labelColumn),
                'group' => $groupColumn ? ((string) data_get($option, $groupColumn) ?: null) : null,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  array<string, mixed>  $customFieldValues
     * @param  array<int, string>  $locales
     */
    private function value(
        string $name,
        array $field,
        ?Model $item,
        array $customFieldValues,
        array $locales,
    ): mixed {
        $type = $field['type'] ?? 'text';
        $translatable = ($field['translatable'] ?? false) === true;
        $isNew = $item === null || ! $item->exists;
        $default = $field['default_value'] ?? ($field['default'] ?? null);

        if (array_key_exists($name, $customFieldValues)) {
            $value = $customFieldValues[$name];

            if ($value === null && $isNew) {
                $value = $default;
            }

            return $translatable && ! is_array($value) ? [] : $this->normalize($type, $value);
        }

        if ($translatable) {
            $value = $item && method_exists($item, 'getTranslations')
                ? $item->getTranslations($name)
                : [];

            if (empty($value) && $isNew) {
                $value = is_array($default)
                    ? $default
                    : collect($locales)->mapWithKeys(static fn (string $locale): array => [$locale => $default])->all();
            }

            return is_array($value) ? $value : [];
        }

        // Never pre-fill a password field: the hash must not leave the server.
        if ($type === 'password') {
            return null;
        }

        if ($type === 'relationship-checkboxes') {
            return $this->relationValues($field, $item);
        }

        $value = $item ? data_get($item, $name) : null;

        if ($value === null && $isNew) {
            $value = $default;
        }

        return $this->normalize($type, $value);
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<int, string>
     */
    private function relationValues(array $field, ?Model $item): array
    {
        if (! $item || ! $item->exists) {
            return [];
        }

        $relation = (string) ($field['relation'] ?? '');
        $valueColumn = (string) ($field['value'] ?? 'id');

        if ($relation === '' || ! method_exists($item, $relation)) {
            return [];
        }

        return $item->{$relation}()->get()
            ->map(static fn (Model $related): string => (string) data_get($related, $valueColumn))
            ->values()
            ->all();
    }

    private function normalize(string $type, mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            $value = $value->value;
        }

        return match (true) {
            $value instanceof CarbonInterface && $type === 'date' => $value->format('Y-m-d'),
            $value instanceof CarbonInterface => $value->format('Y-m-d\TH:i'),
            $value instanceof Collection => $value->all(),
            default => $value,
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Shared
    |--------------------------------------------------------------------------
    */

    /**
     * @param  array<string, mixed>  $viewData
     * @return array{name: string, uri: string, permission: string|null}
     */
    private function resource(array $viewData): array
    {
        $routeName = (string) ($viewData['routeName'] ?? '');
        $prefix = '/'.trim((string) config('cms.admin_prefix', 'admin'), '/').'/';

        return [
            'name' => $routeName,
            'uri' => Str::after(route("{$routeName}.index", [], false), $prefix),
            'permission' => $viewData['permissionBase'] ?? null,
        ];
    }

    /**
     * @return array{view: bool, create: bool, update: bool, delete: bool, duplicate: bool}
     */
    private function abilities(?string $base, bool $duplicable = false, bool $readOnly = false): array
    {
        $user = auth()->user();

        $can = static fn (string $action): bool => $base === null
            ? true
            : (bool) ($user && $user->hasPermission("{$base}.{$action}"));

        return [
            'view' => $can('view'),
            'create' => ! $readOnly && $can('create'),
            'update' => ! $readOnly && $can('update'),
            'delete' => ! $readOnly && $can('delete'),
            'duplicate' => ! $readOnly && $duplicable && $can('create'),
        ];
    }

    private function iso(mixed $value): ?string
    {
        return $value instanceof CarbonInterface ? $value->toIso8601String() : null;
    }
}
