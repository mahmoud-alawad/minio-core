<?php

namespace Minio\Services\Admin;

use Minio\Models\Media;
use Minio\Services\MediaStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

/**
 * Handles file uploads for both the built-in form fields and the
 * ACF-style custom fields (single files, galleries and repeater rows).
 * Storing and removing files is delegated to MediaStorage, which is also
 * where the media hooks live.
 */
class UploadService
{
    public function __construct(private readonly MediaStorage $media) {}

    /**
     * Stores uploaded files for the built-in "image"/"file" fields and
     * replaces the raw UploadedFile instances in the data with the stored
     * path.
     *
     * When no new file is uploaded for a given (locale) field, the previous
     * value is preserved instead of being wiped out. When a file is
     * replaced, the old stored file is deleted from disk. A field can also
     * be explicitly cleared via its "{name}_remove" flag (the image
     * component's "x" button), independently of uploading a new file.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $fields
     * @param  class-string<Model>  $model
     */
    public function process(array $data, array $fields, string $model, ?Model $existing = null, ?Request $request = null): array
    {
        foreach ($fields as $name => $field) {
            if (! in_array($field['type'] ?? null, ['image', 'file'], true)) {
                continue;
            }

            if (! array_key_exists($name, $data)
                && ! ($request?->has("{$name}_remove") || $request?->has("{$name}_media_id"))
            ) {
                continue;
            }

            $disk = $field['disk'] ?? media_disk();
            $directory = $field['directory']
                ?? 'uploads/'.str_replace('\\', '/', strtolower(class_basename($model)));

            $remove = $request?->boolean("{$name}_remove") ?? false;
            $picked = $this->pickedMediaPath($request, $name);

            if (($field['translatable'] ?? false) === true) {
                $existingTranslations = ($existing && method_exists($existing, 'getTranslations'))
                    ? $existing->getTranslations($name)
                    : [];

                $values = [];
                $activeLocale = $this->activeLocale();

                foreach ($this->supportedLocales() as $locale) {
                    $file = $data[$name][$locale] ?? null;
                    $previous = $existingTranslations[$locale] ?? null;

                    if ($file instanceof UploadedFile) {
                        if ($previous) {
                            $this->media->deleteFile($previous, $disk);
                        }

                        $values[$locale] = $this->media->store($file, $directory, $disk)->path;
                    } elseif ($picked !== null && $locale === $activeLocale) {
                        $values[$locale] = $picked;
                    } elseif ($remove && $locale === $activeLocale) {
                        if ($previous) {
                            $this->media->deleteFile($previous, $disk);
                        }

                        $values[$locale] = null;
                    } else {
                        $values[$locale] = $previous;
                    }
                }

                $data[$name] = $values;

                continue;
            }

            $file = $data[$name] ?? null;
            $previous = $existing?->{$name};

            if ($file instanceof UploadedFile) {
                if ($previous) {
                    $this->media->deleteFile($previous, $disk);
                }

                $data[$name] = $this->media->store($file, $directory, $disk)->path;
            } elseif ($picked !== null) {
                $data[$name] = $picked;
            } elseif ($remove) {
                if ($previous) {
                    $this->media->deleteFile($previous, $disk);
                }

                $data[$name] = null;
            } else {
                $data[$name] = $previous;
            }
        }

        return $data;
    }

    /**
     * Stores uploaded files declared by custom fields. Handles:
     *
     *   - top-level image/file fields (translatable included),
     *   - gallery items ([{path?, file?}, ...]),
     *   - repeater rows (image/file subfields submit the new file under
     *     the subfield name and the previous path under "{name}_path").
     *
     * @param  array<string, mixed>  $customFields
     * @param  array<string, array>  $definitions  Flat field name => definition map.
     */
    public function processCustom(
        array $customFields,
        array $definitions,
        ?Model $existing = null,
        ?Request $request = null
    ): array {
        foreach ($customFields as $name => $value) {
            $definition = $definitions[$name] ?? null;

            if ($definition === null) {
                continue;
            }

            $type = $definition['type'] ?? 'text';

            $customFields[$name] = match ($type) {
                'image', 'file' => $this->storeFile($name, $value, $definition, $existing, $request),

                'gallery' => $this->storeGallery($name, $value, $definition, $existing),

                'repeater' => $this->storeRepeater($name, $value, $definition, $existing),

                default => $value,
            };
        }

        return $customFields;
    }

    /**
     * Store a single image/file custom field, preserving the previous
     * value when no new file is uploaded, or clearing it when "{name}_remove"
     * is set.
     */
    private function storeFile(
        string $name,
        mixed $value,
        array $definition,
        ?Model $existing,
        ?Request $request = null
    ): mixed {
        $disk = $definition['disk'] ?? media_disk();
        $directory = $definition['directory'] ?? 'uploads/custom-fields';
        $remove = $request?->boolean("{$name}_remove") ?? false;
        $picked = $this->pickedMediaPath($request, $name);

        if (($definition['translatable'] ?? false) === true) {
            $existingTranslations = $existing?->getFieldTranslations($name) ?? [];

            $values = [];
            $activeLocale = $this->activeLocale();

            foreach ($this->supportedLocales() as $locale) {
                $file = is_array($value) ? ($value[$locale] ?? null) : null;
                $previous = $existingTranslations[$locale] ?? null;

                if ($file instanceof UploadedFile) {
                    if ($previous) {
                        $this->media->deleteFile($previous, $disk);
                    }

                    $values[$locale] = $this->media->store($file, $directory, $disk)->path;
                } elseif ($picked !== null && $locale === $activeLocale) {
                    $values[$locale] = $picked;
                } elseif ($remove && $locale === $activeLocale) {
                    if ($previous) {
                        $this->media->deleteFile($previous, $disk);
                    }

                    $values[$locale] = null;
                } else {
                    $values[$locale] = $previous;
                }
            }

            return $values;
        }

        $previous = $existing?->getFieldRaw($name);

        if ($value instanceof UploadedFile) {
            if ($previous) {
                $this->media->deleteFile($previous, $disk);
            }

            return $this->media->store($value, $directory, $disk)->path;
        }

        if ($picked !== null) {
            return $picked;
        }

        if ($remove) {
            if ($previous) {
                $this->media->deleteFile($previous, $disk);
            }

            return null;
        }

        return $previous;
    }

    /**
     * Store a gallery: [{path?, file?}, ...] becomes a flat list of paths.
     */
    private function storeGallery(
        string $name,
        mixed $value,
        array $definition,
        ?Model $existing
    ): array {
        $disk = $definition['disk'] ?? media_disk();
        $directory = $definition['directory'] ?? 'uploads/custom-fields';

        $existingPaths = $existing
            ? (array) ($existing->getFieldRaw($name) ?? [])
            : [];

        $stored = [];

        foreach ((array) $value as $item) {
            if (is_string($item)) {
                $stored[] = $item;

                continue;
            }

            if (! is_array($item)) {
                continue;
            }

            $path = $item['path'] ?? null;
            $file = $item['file'] ?? null;

            if ($file instanceof UploadedFile) {
                if (is_string($path) && in_array($path, $existingPaths, true)) {
                    $this->media->deleteFile($path, $disk);
                }

                $stored[] = $this->media->store($file, $directory, $disk)->path;
            } elseif (is_string($path) && $path !== '') {
                $stored[] = $path;
            }
        }

        return $stored;
    }

    /**
     * Store a repeater, resolving image/file subfields. The previous path
     * is expected under "{subfield}_path" (sent by the row template).
     */
    private function storeRepeater(
        string $name,
        mixed $value,
        array $definition,
        ?Model $existing
    ): array {
        $disk = $definition['disk'] ?? media_disk();
        $directory = $definition['directory'] ?? 'uploads/custom-fields';
        $subfields = $definition['subfields'] ?? [];

        $existingRows = $existing
            ? (array) ($existing->getFieldRaw($name) ?? [])
            : [];

        $rows = [];

        foreach ((array) $value as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            foreach ($subfields as $subName => $subfield) {
                if (! in_array($subfield['type'] ?? null, ['image', 'file'], true)) {
                    continue;
                }

                $pathKey = "{$subName}_path";
                $file = $row[$subName] ?? null;
                $previous = $row[$pathKey]
                    ?? $existingRows[$index][$subName]
                    ?? null;

                if ($file instanceof UploadedFile) {
                    if ($previous) {
                        $this->media->deleteFile($previous, $disk);
                    }

                    $row[$subName] = $this->media->store($file, $directory, $disk)->path;
                } elseif (! is_string($file)) {
                    $row[$subName] = $previous;
                }

                unset($row[$pathKey]);
            }

            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Resolves the "{name}_media_id" flag (set by the "choose from
     * library" picker) into a stored path, or null when no media was
     * picked for this field.
     */
    private function pickedMediaPath(?Request $request, string $name): ?string
    {
        $id = $request?->input("{$name}_media_id");

        if (empty($id)) {
            return null;
        }

        return Media::find($id)?->path;
    }

    /**
     * The admin locale currently being edited (translatable fields only
     * show/submit one locale at a time).
     */
    private function activeLocale(): string
    {
        return session('admin_locale', config('app.locale'));
    }

    /**
     * The locales supported by the application.
     */
    private function supportedLocales(): array
    {
        return array_keys(config('localization.supportedLocales'));
    }
}
