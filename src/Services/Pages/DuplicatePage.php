<?php

namespace Minio\Services\Pages;

use Minio\Enums\PageStatus;
use Minio\Events\ResourceSaved;
use Minio\Models\Page;

/**
 * Copies a page as a draft, optionally with its whole subtree under the copy.
 * Slugs get a "-copy" suffix (kept unique, trashed pages included).
 */
class DuplicatePage
{
    public function __invoke(Page $source, bool $withChildren = false, string $resourceKey = 'page'): Page
    {
        return $this->copy($source, $source->parent_id, true, $withChildren, $resourceKey);
    }

    private function copy(Page $source, ?int $parentId, bool $isRoot, bool $withChildren, string $resourceKey): Page
    {
        $copy = $source->replicate(['published_at']);
        $copy->parent_id = $parentId;
        $copy->status = PageStatus::Draft->value;
        $copy->published_at = null;

        foreach ((array) $source->getTranslations('title') as $locale => $title) {
            $copy->setTranslation('title', $locale, $isRoot ? trim($title.' '.__('admin.copy_suffix', [], $locale)) : $title);
        }

        foreach ((array) $source->getTranslations('slug') as $locale => $slug) {
            $copy->setTranslation('slug', $locale, $this->uniqueSlug((string) $slug, $locale));
        }

        $copy->save();

        foreach ($source->customFields as $field) {
            $field->replicate()->forceFill(['model_id' => $copy->getKey()])->save();
        }

        ResourceSaved::dispatch($resourceKey, $copy, true);

        if ($withChildren) {
            foreach (Page::where('parent_id', $source->getKey())->get() as $child) {
                $this->copy($child, $copy->getKey(), false, true, $resourceKey);
            }
        }

        return $copy;
    }

    private function uniqueSlug(string $slug, string $locale): string
    {
        $candidate = "{$slug}-copy";
        $number = 2;

        while (Page::withTrashed()->where("slug->{$locale}", $candidate)->exists()) {
            $candidate = "{$slug}-copy-{$number}";
            $number++;
        }

        return $candidate;
    }
}
