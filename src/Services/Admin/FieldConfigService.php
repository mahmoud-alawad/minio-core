<?php

namespace Minio\Services\Admin;

use Illuminate\Database\Eloquent\Model;

/**
 * Merges the ACF-style custom field definitions into the form field
 * configuration used by the admin CRUD views, translating labels and
 * injecting per-field locale data.
 */
class FieldConfigService
{
    public function __construct(
        private readonly CustomFieldService $customFields
    ) {}

    /**
     * Appends the custom fields of every registered group to the built-in
     * field configuration, placed under their own tab. Values are resolved
     * from the custom fields storage (not the model attributes) and
     * returned separately as $customFieldValues.
     *
     * @param  array<string, mixed>  $fields
     * @param  class-string<Model>  $model
     * @return array{fields: array<string, mixed>, customFieldValues: array<string, mixed>}
     */
    public function mergeCustomFields(
        array $fields,
        string $model,
        ?Model $item,
        string $locale,
        array $supportedLocales
    ): array {
        if (! $this->customFields->supports($model)) {
            return [
                'fields' => $fields,
                'customFieldValues' => [],
            ];
        }

        $values = [];

        foreach ($this->customFields->groups($model, $item) as $group) {
            foreach ($group->fields() as $name => $field) {
                if (array_key_exists($name, $fields)) {
                    continue;
                }

                if (isset($field['label'])) {
                    $field['label'] = __($field['label']);
                }

                if (isset($field['placeholder'])) {
                    $field['placeholder'] = __($field['placeholder']);
                }

                if (isset($field['description'])) {
                    $field['description'] = __($field['description']);
                }

                if (! empty($field['options']) && is_array($field['options'])) {
                    foreach ($field['options'] as $optionValue => $optionLabel) {
                        $field['options'][$optionValue] = __($optionLabel);
                    }
                }

                if (($field['type'] ?? null) === 'repeater') {
                    foreach ($field['subfields'] ?? [] as $subName => &$subfield) {
                        if (isset($subfield['label'])) {
                            $subfield['label'] = __($subfield['label']);
                        }

                        if (($subfield['translatable'] ?? false) === true) {
                            $subfield['locale'] = $locale;
                            $subfield['locales'] = $supportedLocales;
                        }
                    }

                    unset($subfield);
                }

                if (($field['translatable'] ?? false) === true) {
                    $field['locale'] = $locale;
                    $field['locales'] = $supportedLocales;
                }

                $field['tab'] = 'admin.form.custom_fields';

                $fields[$name] = $field;

                $values[$name] = $item && method_exists($item, 'getFieldRaw')
                    ? (($field['translatable'] ?? false) === true
                        ? $item->getFieldTranslations($name)
                        : $item->getFieldRaw($name))
                    : null;
            }
        }

        return [
            'fields' => $fields,
            'customFieldValues' => $values,
        ];
    }
}
