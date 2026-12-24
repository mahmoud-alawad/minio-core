<?php

namespace Minio\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Minio\Models\Menu;
use Minio\Models\MenuItem;

/**
 * @mixin Menu
 */
class MenuResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'location' => $this->location,
            'name' => $this->getTranslation('name', $locale),
            'items' => $this->rootItems->where('is_active', true)->map(fn (MenuItem $item) => $this->item($item, $locale))->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(MenuItem $item, string $locale): array
    {
        return [
            'id' => $item->id,
            'label' => $item->resolvedLabel($locale),
            'url' => $item->resolvedUrl($locale),
            'target' => $item->target,
            'css_class' => $item->css_class,
            'children' => $item->children->where('is_active', true)->map(fn (MenuItem $child) => $this->item($child, $locale))->values()->all(),
        ];
    }
}
