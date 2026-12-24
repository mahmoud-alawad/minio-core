<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * A point-in-time snapshot of a record, taken whenever it is saved.
 */
class Revision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['revisionable_type', 'revisionable_id', 'user_id', 'snapshot', 'checksum', 'summary'];

    protected function casts(): array
    {
        return ['snapshot' => 'array'];
    }

    public function revisionable(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model'), 'user_id');
    }
}
