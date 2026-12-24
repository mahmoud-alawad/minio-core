<?php

namespace Minio\Models;

use Minio\Traits\ConvertsToFieldConfig;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single field belonging to a BlockType, defined through the admin
 * builder. Same shape as Field (FieldGroup subfields), but scoped to
 * page-content blocks instead of ACF-style custom fields.
 */
class BlockField extends Model
{
    use ConvertsToFieldConfig;

    protected $fillable = [
        'block_type_id',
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
     * Field types the block builder can create/edit. No repeater/gallery
     * support (blocks are already the repeatable unit).
     */
    public const array TYPES = [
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

    public function blockType(): BelongsTo
    {
        return $this->belongsTo(BlockType::class);
    }
}
