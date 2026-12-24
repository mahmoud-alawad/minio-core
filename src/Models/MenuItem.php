<?php

namespace Minio\Models;

use Minio\Support\MenuItemTypes;
use Minio\Traits\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    use HasTranslations;

    protected $fillable = [
        'menu_id',
        'parent_id',
        'label',
        'type',
        'item_id',
        'url',
        'order',
        'target',
        'css_class',
        'is_active',
    ];

    protected array $translatable = [
        'label',
    ];

    protected function casts(): array
    {
        return [
            'label' => 'array',
            'order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('order');
    }

    /**
     * Resolve the URL for this menu item: a plain link for "url" items,
     * or delegated to the linked type's own resolver (see MenuItemTypes)
     * for anything else (pages today, other models in the future).
     */
    public function resolvedUrl(?string $locale = null): ?string
    {
        if ($this->type === 'url') {
            return $this->url;
        }

        $definition = MenuItemTypes::get($this->type);

        if ($definition && $this->item_id) {
            $resolved = ($definition['resolveUrl'])($this->item_id, $locale ?? app()->getLocale());

            if ($resolved !== null) {
                return $resolved;
            }
        }

        return $this->url ?? '#';
    }

    /**
     * Resolve the label for the given locale.
     */
    public function resolvedLabel(?string $locale = null): ?string
    {
        return $this->getTranslation('label', $locale ?? app()->getLocale());
    }
}
