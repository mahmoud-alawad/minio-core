<?php

namespace Minio\Models;

use Minio\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Permission extends Model
{
    use HasFactory;
    use SoftDeletes;
    use HasTranslations;

    protected $fillable = [
        'name',
        'slug',
        'group',
        'description',
        'is_system',
    ];

    /**
     * Translatable attributes.
     *
     */
    protected array $translatable = [
        'name',
        'group',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
            'group' => 'array',
            'description' => 'array',

            'slug' => 'string',
            'is_system' => 'boolean',
        ];
    }

    /**
     * Roles assigned to this permission.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
