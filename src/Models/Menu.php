<?php

namespace Minio\Models;

use Minio\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Menu extends Model
{
    use HasTranslations;

    protected $fillable = [
        'name',
        'slug',
        'location',
    ];

    protected array $translatable = [
        'name',
    ];

    protected function casts(): array
    {
        return [
            'name' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->with('children');
    }

    public function rootItems(): HasMany
    {
        return $this->hasMany(MenuItem::class)
            ->whereNull('parent_id')
            ->with('children')
            ->orderBy('order');
    }
}
