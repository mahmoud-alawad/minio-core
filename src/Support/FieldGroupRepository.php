<?php

namespace Minio\Support;

use Minio\Models\FieldGroup;
use Illuminate\Database\Eloquent\Model;

class FieldGroupRepository
{
    /**
     * All field groups defined via the admin builder, keyed by their
     * unique key.
     * @return array<string, FieldGroup>
     */
    public function all(): array
    {
        return FieldGroup::query()
            ->get()
            ->keyBy(fn (FieldGroup $group) => $group->key())
            ->all();
    }

    /**
     * All field groups targeting the given model.
     * When a record instance is provided, only the groups applying to that
     * specific record are returned (per-record assignment).
     * @return array<string, FieldGroup>
     */
    public function forModel(Model|string $model, ?Model $item = null): array
    {
        $class = \is_string($model)
            ? $model
            : $model::class;

        return \array_filter(
            $this->all(),
            fn (FieldGroup $group) => $group->targets($class)
                && ($item === null || $group->appliesTo($item))
        );
    }

    public function find(string $key): ?FieldGroup
    {
        return $this->all()[$key] ?? null;
    }

    /**
     * Resolve the definition of a single field (top-level or repeater
     * subfield) across all groups targeting the model.
     */
    public function fieldDefinition(Model|string $model, string $name, ?Model $item = null): ?array
    {
        foreach ($this->forModel($model, $item) as $group) {
            $fields = $group->fields();

            if (\array_key_exists($name, $fields)) {
                return $fields[$name];
            }

            foreach ($fields as $field) {
                if (($field['type'] ?? null) !== 'repeater') {
                    continue;
                }

                $subfields = $field['subfields'] ?? [];

                if (\array_key_exists($name, $subfields)) {
                    return $subfields[$name];
                }
            }
        }

        return null;
    }

    /**
     * Find the group key that owns the given field name.
     */
    public function groupKeyForField(Model|string $model, string $name, ?Model $item = null): ?string
    {
        foreach ($this->forModel($model, $item) as $group) {
            $fields = $group->fields();

            if (\array_key_exists($name, $fields)) {
                return $group->key();
            }

            foreach ($fields as $field) {
                if (($field['type'] ?? null) === 'repeater') {
                    $subfields = $field['subfields'] ?? [];

                    if (\array_key_exists($name, $subfields)) {
                        return $group->key();
                    }
                }
            }
        }

        return null;
    }
}
