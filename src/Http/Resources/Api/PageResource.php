<?php

namespace Minio\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Minio\Models\Page;
use Minio\Services\Content\ContentModes;

/**
 * @mixin Page
 */
class PageResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = app()->getLocale();

        return [
            'id' => $this->id,
            'locale' => $locale,
            'title' => $this->getTranslation('title', $locale),
            'slug' => $this->getTranslation('slug', $locale),
            'path' => $this->fullPath($locale),
            'parent_id' => $this->parent_id,
            'status' => $this->status,
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
            'seo' => [
                'title' => $this->getTranslation('meta_title', $locale),
                'description' => $this->getTranslation('meta_description', $locale),
                'keywords' => $this->getTranslation('meta_keywords', $locale),
                'canonical_url' => $this->getTranslation('canonical_url', $locale),
                'robots' => $this->robots,
            ],
            'content' => app(ContentModes::class)->toApi($this->resource, $locale),
        ];
    }
}
