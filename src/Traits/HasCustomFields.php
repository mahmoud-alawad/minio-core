<?php

namespace Minio\Traits;

use Minio\Models\CustomField;
use Minio\Support\FieldGroupRepository;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Adds ACF-style custom fields to any Eloquent model.
 *
 * Field groups are defined via the admin builder (Settings > Custom
 * fields), stored in the field_groups/fields tables. Values are stored
 * per model record in the custom_fields table and resolved with
 * $model->getField('name').
 */
trait HasCustomFields
{
    /*
    |--------------------------------------------------------------------------
    | Lifecycle
    |--------------------------------------------------------------------------
    */

    protected static function bootHasCustomFields(): void
    {
        static::forceDeleted(function ($model) {
            $model->customFields()->delete();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function customFields(): MorphMany
    {
        return $this->morphMany(CustomField::class, 'model');
    }

    /*
    |--------------------------------------------------------------------------
    | Field groups
    |--------------------------------------------------------------------------
    */

    /**
     * All field groups targeting this model record.
     */
    public function fieldGroups(): array
    {
        return app(FieldGroupRepository::class)->forModel($this, $this);
    }

    public function hasFieldGroup(string $key): bool
    {
        return isset($this->fieldGroups()[$key]);
    }

    /**
     * Definition of the given field (top-level or repeater subfield), or
     * null when no registered group defines it.
     */
    public function fieldDefinition(string $name): ?array
    {
        return app(FieldGroupRepository::class)
            ->fieldDefinition($this, $name, $this);
    }

    /*
    |--------------------------------------------------------------------------
    | Reading
    |--------------------------------------------------------------------------
    */

    /**
     * Raw stored value for the field.
     */
    public function getFieldRaw(string $name, mixed $default = null): mixed
    {
        $field = $this->customFields()
            ->where('name', $name)
            ->first();

        return $field?->value ?? $default;
    }

    /**
     * Full translations map for a translatable field.
     */
    public function getFieldTranslations(string $name): array
    {
        $value = $this->getFieldRaw($name);

        return \is_array($value) ? $value : [];
    }

    public function hasField(string $name): bool
    {
        return $this->customFields()
            ->where('name', $name)
            ->exists();
    }

    public function hasFieldValue(string $name): bool
    {
        $value = $this->getFieldRaw($name);

        if (\is_array($value)) {
            return ! empty($value);
        }

        return $value !== null && $value !== '';
    }

    /**
     * Localized value for the field, mirroring the HasTranslations
     * behavior:
     *
     *   - translatable fields resolve the value for the given (or current)
     *     locale, falling back to the app fallback locale;
     *   - repeater fields localize every translatable subfield in each row;
     *   - every other type returns the raw value.
     */
    public function getField(string $name, ?string $locale = null, mixed $default = null): mixed
    {
        if (! $this->hasField($name)) {
            return $default;
        }

        $value = $this->getFieldRaw($name);

        if ($value === null) {
            return $default;
        }

        $definition = $this->fieldDefinition($name);

        if ($definition === null) {
            return $value;
        }

        $type = $definition['type'] ?? 'text';

        if ($type === 'repeater') {
            return $this->resolveRepeaterField(
                (array) $value,
                $definition['subfields'] ?? [],
                $locale ?? app()->getLocale()
            );
        }

        if (($definition['translatable'] ?? false) === true && \is_array($value)) {
            return $this->resolveLocale($value, $locale);
        }

        return $value;
    }

    /**
     * Alias for getField().
     */
    public function field(string $name, ?string $locale = null, mixed $default = null): mixed
    {
        return $this->getField($name, $locale, $default);
    }

    /*
    |--------------------------------------------------------------------------
    | Writing
    |--------------------------------------------------------------------------
    */

    /**
     * Set a field value. Translatable fields accept either the full
     * translations map or a single-locale array, which gets merged with
     * the previously stored translations.
     */
    public function setField(string $name, mixed $value, ?string $group = null): static
    {
        $definition = $this->fieldDefinition($name);

        if (($definition['translatable'] ?? false) === true && \is_array($value)) {
            $existing = $this->getFieldTranslations($name);

            if (! empty($existing)) {
                $value = array_merge($existing, $value);
            }
        }

        $group ??= app(FieldGroupRepository::class)
            ->groupKeyForField($this, $name, $this);

        if (
            $value === null
            || (\is_array($value) && empty($value))
        ) {
            $this->deleteField($name);

            return $this;
        }

        CustomField::updateOrCreate(
            [
                'model_type' => $this->getMorphClass(),
                'model_id' => $this->getKey(),
                'name' => $name,
            ],
            [
                'group' => $group ?? '',
                'value' => $value,
            ]
        );

        return $this;
    }

    /**
     * Set multiple fields at once (name => value).
     */
    public function setCustomFields(array $values): static
    {
        foreach ($values as $name => $value) {
            $this->setField((string) $name, $value);
        }

        return $this;
    }

    public function deleteField(string $name): void
    {
        $this->customFields()
            ->where('name', $name)
            ->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    protected function resolveLocale(array $translations, ?string $locale = null): mixed
    {
        $locale ??= app()->getLocale();

        if (\array_key_exists($locale, $translations)) {
            return $translations[$locale];
        }

        $fallback = config('app.fallback_locale');

        if (\array_key_exists($fallback, $translations)) {
            return $translations[$fallback];
        }

        return null;
    }

    /**
     * Resolve every repeater row, localizing translatable subfields.
     */
    protected function resolveRepeaterField(array $rows, array $subfields, string $locale): array
    {
        $resolved = [];

        foreach ($rows as $row) {
            if (! \is_array($row)) {
                continue;
            }

            $resolvedRow = [];

            foreach ($subfields as $subName => $subfield) {
                if (! \array_key_exists($subName, $row)) {
                    continue;
                }

                $subValue = $row[$subName];

                if (
                    ($subfield['translatable'] ?? false) === true
                    && \is_array($subValue)
                ) {
                    $resolvedRow[$subName] = $this->resolveLocale($subValue, $locale);
                } else {
                    $resolvedRow[$subName] = $subValue;
                }
            }

            // Preserve any stored keys not defined as subfields.
            $resolvedRow = array_merge($row, $resolvedRow);

            $resolved[] = $resolvedRow;
        }

        return $resolved;
    }
}
