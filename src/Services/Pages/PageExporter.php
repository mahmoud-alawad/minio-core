<?php

namespace Minio\Services\Pages;

use Minio\Models\Page;

/**
 * Serialises every page (translations, SEO, content) with its parent given by
 * slug path, so the file can be imported on another install.
 */
class PageExporter
{
    /**
     * @return array{version: int, pages: array<int, array<string, mixed>>}
     */
    public function export(string $locale): array
    {
        return [
            'version' => 1,
            'pages' => Page::query()->orderBy('id')->get()->map(fn (Page $page) => [
                'path' => $page->fullPath($locale) ?: null,
                'parent_path' => $page->parent?->fullPath($locale),
                'status' => $page->status,
                'robots' => $page->robots,
                'title' => $page->getTranslations('title'),
                'slug' => $page->getTranslations('slug'),
                'meta_title' => $page->getTranslations('meta_title'),
                'meta_description' => $page->getTranslations('meta_description'),
                'meta_keywords' => $page->getTranslations('meta_keywords'),
                'canonical_url' => $page->getTranslations('canonical_url'),
                'content' => $page->content,
            ])->all(),
        ];
    }
}
