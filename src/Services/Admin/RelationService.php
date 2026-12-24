<?php

namespace Minio\Services\Admin;

use Illuminate\Database\Eloquent\Model;

/**
 * Handles input meant for many-to-many relationships: pulls the selected
 * IDs out of the request data and syncs them onto the model.
 */
class RelationService
{
    /**
     * Extracts input meant for many-to-many relationships (fields declaring
     * a "relation" key, e.g. relationship-checkboxes) out of the data array,
     * since those keys do not map to a fillable column on the model.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $fields
     * @return array<string, array<int, int|string>> Relation name => selected IDs.
     */
    public function extract(array &$data, array $fields): array
    {
        $relations = [];

        foreach ($fields as $name => $field) {
            if (empty($field['relation'])) {
                continue;
            }

            $relations[$field['relation']] = array_values(array_filter(
                (array) ($data[$name] ?? [])
            ));

            unset($data[$name]);
        }

        return $relations;
    }

    /**
     * Syncs the previously extracted relation input onto the model.
     *
     * @param  array<string, array<int, int|string>>  $relations
     */
    public function sync(Model $item, array $relations): void
    {
        foreach ($relations as $relation => $ids) {
            if (method_exists($item, $relation)) {
                $item->{$relation}()->sync($ids);
            }
        }
    }
}
