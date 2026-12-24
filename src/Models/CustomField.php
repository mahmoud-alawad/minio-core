<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CustomField extends Model
{
    protected $table = 'custom_fields';

    protected $fillable = [
        'model_type',
        'model_id',
        'group',
        'name',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public function model(): MorphTo
    {
        return $this->morphTo();
    }
}
