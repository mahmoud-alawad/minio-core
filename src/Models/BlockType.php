<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A reusable, admin-defined block template (e.g. Hero, CTA, FAQ) that
 * editors can insert into a page's block builder. Its fields are defined
 * through the admin builder, same mechanism as FieldGroup/Field.
 */
class BlockType extends Model
{
    protected $fillable = [
        'key',
        'name',
        'description',
    ];

    public function fieldRows(): HasMany
    {
        return $this->hasMany(BlockField::class)->orderBy('id');
    }

    /**
     * @return array<string, array>
     */
    public function fields(): array
    {
        return $this->fieldRows
            ->mapWithKeys(fn (BlockField $field) => [$field->name => $field->toConfig()])
            ->all();
    }
}
