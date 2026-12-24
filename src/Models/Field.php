<?php

namespace Minio\Models;

use Minio\Traits\ConvertsToFieldConfig;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single custom field belonging to a FieldGroup, defined entirely
 * through the admin builder (no PHP field-definition classes involved).
 */
class Field extends Model
{
    use ConvertsToFieldConfig;

    protected $fillable = [
        'field_group_id',
        'name',
        'label',
        'type',
        'placeholder',
        'description',
        'options',
        'required',
        'translatable',
        'width',
    ];

    protected function casts(): array
    {
        return [
            'required' => 'boolean',
            'translatable' => 'boolean',
            'width' => 'integer',
        ];
    }

    /**
     * Field types the admin builder can create/edit. Repeaters, galleries,
     * multi-checkboxes and relationship pickers aren't supported by this
     * generic builder (they need option/subfield builders of their own).
     */
    public const TYPES = [
        'text',
        'textarea',
        'number',
        'email',
        'url',
        'date',
        'datetime',
        'select',
        'toggle',
        'image',
        'rich_text',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(FieldGroup::class, 'field_group_id');
    }
}
