<?php

namespace Minio\Services\Admin;

use Minio\Support\FieldGroupRepository;
use Illuminate\Database\Eloquent\Model;

/**
 * Manages ACF-style custom fields for a managed model: discovers field
 * groups, extracts custom field input out of the validated request data
 * and persists the values on the model.
 */
class CustomFieldService
{
    public function __construct(
        private readonly FieldGroupRepository $repository
    ) {}

    /**
     * Whether the given model class uses the HasCustomFields trait.
     *
     * @param  class-string<Model>  $model
     */
    public function supports(string $model): bool
    {
        return method_exists($model, 'getField');
    }

    /**
     * Field groups targeting the given model class.
     *
     * When a record instance is provided, only the groups applying to that
     * specific record are returned.
     *
     * @param  class-string<Model>  $model
     */
    public function groups(string $model, ?Model $item = null): array
    {
        return $this->repository->forModel($model, $item);
    }

    /**
     * Definition of a single custom field (top-level or repeater subfield),
     * or null when no registered group defines it.
     *
     * @param  class-string<Model>  $model
     */
    public function definition(string $model, string $name, ?Model $item = null): ?array
    {
        return $this->repository->fieldDefinition($model, $name, $item);
    }

    /**
     * Flat map of every custom field name to its definition.
     *
     * @param  class-string<Model>  $model
     * @return array<string, array>
     */
    public function definitions(string $model, ?Model $item = null): array
    {
        $definitions = [];

        foreach ($this->groups($model, $item) as $group) {
            foreach ($group->fields() as $name => $field) {
                $definitions[$name] = $field;
            }
        }

        return $definitions;
    }

    /**
     * Pulls the validated custom field values out of the data array so
     * they are not mass-assigned onto the model.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $builtInFields
     * @return array<string, mixed>
     */
    public function extractInput(array &$data, array $builtInFields, string $model, ?Model $item = null): array
    {
        $custom = [];

        if (! $this->supports($model)) {
            return $custom;
        }

        foreach ($this->groups($model, $item) as $group) {
            foreach (array_keys($group->fields()) as $name) {
                if (array_key_exists($name, $builtInFields)) {
                    continue;
                }

                if (! array_key_exists($name, $data)) {
                    continue;
                }

                $custom[$name] = $data[$name];
                unset($data[$name]);
            }
        }

        return $custom;
    }

    /**
     * Persists the custom field values on the model. Unchecked toggle and
     * checkbox fields simply do not submit: false is stored explicitly so
     * the saved value is not stale.
     *
     * Only the fields of the groups applying to the given record are saved;
     * values stored under groups that no longer apply to the record (e.g.
     * after switching the page field group) are removed.
     *
     * @param  array<string, mixed>  $customFields
     * @param  array<string, mixed>  $builtInFields
     */
    public function save(
        Model $item,
        array $customFields,
        array $builtInFields,
        string $model
    ): void {
        if (! $this->supports($model)) {
            return;
        }

        $groups = $this->groups($model, $item);

        $allowedNames = [];

        foreach ($groups as $group) {
            foreach ($group->fields() as $name => $field) {
                if (array_key_exists($name, $builtInFields)) {
                    continue;
                }

                $allowedNames[] = $name;

                if (! in_array($field['type'] ?? null, ['toggle', 'checkbox'], true)) {
                    continue;
                }

                // Unchecked toggle/checkbox fields do not submit at all:
                // store false explicitly so the saved value is not stale.
                $customFields[$name] ??= false;

                // The form submits a string ("0"/"1"/"on"/"off"/...):
                // normalize it to a real boolean before persisting.
                $customFields[$name] = filter_var(
                    $customFields[$name],
                    FILTER_VALIDATE_BOOLEAN
                );
            }
        }

        $customFields = array_intersect_key(
            $customFields,
            array_flip(array_unique($allowedNames))
        );

        $applicableGroupKeys = array_keys($groups);

        $item->customFields()
            ->where('group', '!=', '')
            ->whereNotNull('group')
            ->whereNotIn('group', $applicableGroupKeys)
            ->delete();

        $item->setCustomFields($customFields);
    }
}
