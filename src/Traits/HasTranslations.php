<?php

namespace Minio\Traits;

use Illuminate\Support\Arr;
use InvalidArgumentException;

trait HasTranslations
{
    /**
     * Get the attributes configured as translatable.
     */
    public function getTranslatableAttributes(): array
    {
        return property_exists($this, 'translatable')
            ? $this->translatable
            : [];
    }

    /**
     * Check if an attribute is translatable.
     */
    public function isTranslatableAttribute(string $key): bool
    {
        return \in_array(
            $key,
            $this->getTranslatableAttributes(),
            true
        );
    }

    /**
     * Get all translations for an attribute.
     */
    public function getTranslations(
        string $attribute,
        ?array $allowedLocales = null
    ): array {
        if (! $this->isTranslatableAttribute($attribute)) {
            return [];
        }

        $value = $this->getRawOriginal($attribute);

        if ($value === null || $value === '') {
            return [];
        }

        if (\is_string($value)) {
            $decoded = json_decode($value, true);

            return \is_array($decoded)
                ? $decoded
                : [];
        }

        $translations = \is_array($value) ? $value : [];

        if ($allowedLocales === null) {
            return $translations;
        }

        return Arr::only(
            $translations,
            $allowedLocales
        );
    }

    /**
     * Get a translation for a specific locale.
     */
    public function getTranslation(
        string $attribute,
        ?string $locale = null,
        bool $useFallbackLocale = true
    ): ?string {
        if (! $this->isTranslatableAttribute($attribute)) {
            return $this->getAttribute($attribute);
        }

        $locale ??= app()->getLocale();

        $translations = $this->getTranslations($attribute);

        if (
            \array_key_exists($locale, $translations)
            && $translations[$locale] !== null
        ) {
            return $translations[$locale];
        }

        if ($useFallbackLocale) {
            $fallback = config('app.fallback_locale');

            if (
                \array_key_exists($fallback, $translations)
                && $translations[$fallback] !== null
            ) {
                return $translations[$fallback];
            }
        }

        return null;
    }

    /**
     * Set a single translation.
     */
    public function setTranslation(
        string $attribute,
        string $locale,
        mixed $value
    ): static {
        if (! $this->isTranslatableAttribute($attribute)) {
            throw new InvalidArgumentException(
                "Attribute [{$attribute}] is not translatable."
            );
        }

        $translations = $this->getTranslations($attribute);

        $translations[$locale] = $value;

        $this->setAttribute(
            $attribute,
            $translations
        );

        return $this;
    }

    /**
     * Set multiple translations.
     */
    public function setTranslations(
        string $attribute,
        array $translations
    ): static {
        if (! $this->isTranslatableAttribute($attribute)) {
            throw new InvalidArgumentException(
                "Attribute [{$attribute}] is not translatable."
            );
        }

        $this->setAttribute(
            $attribute,
            $translations
        );

        return $this;
    }

    /**
     * Get the translated value automatically when
     * accessing a model attribute.
     * @param string $key
     */
    public function getAttribute($key)
    {
        if (
            \is_string($key)
            && $this->isTranslatableAttribute($key)
        ) {
            return $this->getTranslation($key);
        }

        return parent::getAttribute($key);
    }

    /**
     * Prepare translatable attributes before saving.
     * @param string $key
     * @param string|array|null $value
     */
    public function setAttribute($key, $value)
    {
        if (
            \is_string($key)
            && $this->isTranslatableAttribute($key)
        ) {
            if ($value === null) {
                return parent::setAttribute($key, null);
            }

            if (\is_string($value)) {
                $locale = app()->getLocale();

                $translations = $this->getTranslations($key);

                $translations[$locale] = $value;

                return parent::setAttribute(
                    $key,
                    $translations
                );
            }

            if (\is_array($value)) {
                return parent::setAttribute(
                    $key,
                    $value
                );
            }
        }

        return parent::setAttribute($key, $value);
    }
}
