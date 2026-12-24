<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Form extends Model
{
    protected $guarded = [];

    protected $casts = [
        'status' => 'string',
    ];

    public const STATUSES = ['draft', 'active'];

    public function fieldRows(): HasMany
    {
        return $this->hasMany(FormField::class)->orderBy('sort_order')->orderBy('id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class)->orderByDesc('id');
    }

    public function isActive(): bool
    {
        return $this->getAttribute('status') === 'active';
    }
}