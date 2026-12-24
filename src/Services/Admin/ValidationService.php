<?php

namespace Minio\Services\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Builds the validation rules for the admin CRUD forms, combining the
 * built-in field configuration with the ACF-style custom field
 * definitions (per-locale rules, gallery items and repeater subfields).
 */
class ValidationService
{
    public function __construct(
        private readonly CustomFieldService $customFields
    ) {}

    /**
     * Validates the request using the field configuration.
     *
     * The form only ever shows/submits an input for the currently active
     * admin locale (switched via the header language picker), so that is
     * the only locale we validate here. Other locales keep whatever value
     * they already had.
     *
     * @param  array<string, mixed>  $fields
     * @param  class-string<Model>  $model
     */
    public function validated(
        Request $request,
        array $fields,
        string $model,
        string $activeLocale,
        ?Model $item = null
    ): array {
        return $request->validate($this->rules($fields, $model, $activeLocale, $item));
    }

    /**
     * Builds the full rules array for the given field configuration.
     *
     * @param  array<string, mixed>  $fields
     * @param  class-string<Model>  $model
     * @return array<string, mixed>
     */
    public function rules(array $fields, string $model, string $activeLocale, ?Model $item = null): array
    {
        $rules = [];

        foreach ($fields as $name => $field) {
            if (($field['translatable'] ?? false) === true) {
                if (empty($field['rules']) && empty($field['locale_rules'])) {
                    continue;
                }

                $rules[$name] = ['nullable', 'array'];

                $localeRules = $field['locale_rules']
                    ?? $field['rules'];

                $rules["{$name}.{$activeLocale}"] = $localeRules;

                continue;
            }

            if (empty($field['rules'])) {
                continue;
            }

            $rules[$name] = $field['rules'];

            if (! empty($field['item_rules'])) {
                $rules["{$name}.*"] = $field['item_rules'];
            }
        }

        if ($this->customFields->supports($model)) {
            foreach ($this->customFields->groups($model, $item) as $group) {
                foreach ($group->fields() as $name => $field) {
                    if (array_key_exists($name, $fields)) {
                        continue;
                    }

                    $this->buildCustomRules($rules, $name, $field, $activeLocale);
                }
            }
        }

        return $rules;
    }

    /**
     * Builds the validation rules for a single custom field, including
     * per-locale rules, gallery items and repeater subfields.
     *
     * @param  array<string, mixed>  $rules
     */
    private function buildCustomRules(
        array &$rules,
        string $name,
        array $field,
        string $activeLocale
    ): void {
        $type = $field['type'] ?? 'text';

        if (($field['translatable'] ?? false) === true) {
            $rules[$name] = ['nullable', 'array'];

            $rules["{$name}.{$activeLocale}"] = $field['locale_rules']
                ?? $field['rules']
                ?? ['nullable'];

            return;
        }

        if (! empty($field['rules'])) {
            $rules[$name] = $field['rules'];
        }

        if ($type === 'gallery') {
            $rules["{$name}.*.path"] = ['nullable', 'string'];

            $rules["{$name}.*.file"] = [
                'nullable',
                'image',
                'mimes:'.($field['mimes'] ?? 'jpg,jpeg,png,webp,avif'),
                'max:'.($field['max_size'] ?? 5120),
            ];

            return;
        }

        if ($type === 'repeater') {
            if (! empty($field['item_rules'])) {
                $rules["{$name}.*"] = $field['item_rules'];
            }

            foreach ($field['subfields'] ?? [] as $subName => $subfield) {
                $subKey = "{$name}.*.{$subName}";

                if (($subfield['translatable'] ?? false) === true) {
                    $rules["{$subKey}.{$activeLocale}"] = $subfield['locale_rules']
                        ?? $subfield['rules']
                        ?? ['nullable'];

                    continue;
                }

                if (in_array($subfield['type'] ?? null, ['image', 'file'], true)) {
                    $rules[$subKey] = [
                        'nullable',
                        'image',
                        'mimes:'.($subfield['mimes'] ?? 'jpg,jpeg,png,webp,avif,svg'),
                        'max:'.($subfield['max_size'] ?? 5120),
                    ];

                    $rules["{$subKey}_path"] = ['nullable', 'string'];

                    continue;
                }

                if (! empty($subfield['rules'])) {
                    $rules[$subKey] = $subfield['rules'];
                }
            }
        }
    }
}
