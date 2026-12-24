<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A DB-driven ACF-style field group: a named set of custom fields
 * targeting a model, either applied to every record ("all") or to a
 * single specific record ("record", via location_id).
 *
 * Exposes the same duck-typed contract the admin custom-fields pipeline
 * (FieldGroupRepository, CustomFieldService, FieldConfigService,
 * ValidationService) already expects: key(), title(), description(),
 * targets(), appliesTo(), fields().
 */
class FieldGroup extends Model
{
    protected $fillable = [
        'model',
        'key',
        'title',
        'description',
        'location_type',
        'location_id',
    ];

    protected function casts(): array
    {
        return [
            'location_id' => 'integer',
        ];
    }

    public function fieldRows(): HasMany
    {
        return $this->hasMany(Field::class)->orderBy('id');
    }

    public function key(): string
    {
        return (string) $this->getAttribute('key');
    }

    public function title(): string
    {
        return (string) $this->getAttribute('title');
    }

    public function description(): ?string
    {
        return $this->getAttribute('description');
    }

    public function targets(Model|string $model): bool
    {
        $class = is_string($model) ? $model : $model::class;

        return $this->model === $class;
    }

    public function appliesTo(Model $record): bool
    {
        if (! $this->targets($record)) {
            return false;
        }

        if ($this->location_type === 'record') {
            return $this->location_id !== null
                && (int) $this->location_id === (int) $record->getKey();
        }

        return true;
    }

    /**
     * @return array<string, array>
     */
    public function fields(): array
    {
        return $this->fieldRows
            ->mapWithKeys(fn (Field $field) => [$field->name => $field->toConfig()])
            ->all();
    }
}
