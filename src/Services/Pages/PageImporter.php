<?php

namespace Minio\Services\Pages;

use Illuminate\Database\UniqueConstraintViolationException;
use Minio\Enums\PageStatus;
use Minio\Models\Page;

/**
 * Creates pages from import rows. Everything arrives as a draft; a page whose
 * slug already exists under the same parent is skipped.
 */
class PageImporter
{
    /**
     * @param  array<int, PageImportRow>  $rows
     */
    public function import(array $rows, string $locale): PageImportResult
    {
        usort($rows, fn (PageImportRow $a, PageImportRow $b) => $a->depth() <=> $b->depth());

        $created = 0;
        $skipped = 0;
        $idsByPath = [];

        foreach ($rows as $row) {
            $parentId = $row->parentPath !== null
                ? ($idsByPath[$row->parentPath] ?? $this->findIdByPath($row->parentPath, $locale))
                : null;

            if ($this->exists($row, $parentId)) {
                $skipped++;

                continue;
            }

            try {
                $page = Page::create($row->toAttributes($parentId) + ['status' => PageStatus::Draft->value]);
            } catch (UniqueConstraintViolationException) {
                $skipped++;

                continue;
            }

            if ($row->path !== null) {
                $idsByPath[$row->path] = $page->id;
            }

            $created++;
        }

        return new PageImportResult($created, $skipped);
    }

    private function exists(PageImportRow $row, ?int $parentId): bool
    {
        return Page::where('parent_id', $parentId)->get()->contains(
            fn (Page $page) => collect($row->slug)->contains(fn (string $slug, string $locale) => $page->getTranslation('slug', $locale, false) === $slug)
        );
    }

    private function findIdByPath(string $path, string $locale): ?int
    {
        return Page::all()->first(fn (Page $page) => $page->fullPath($locale) === $path)?->id;
    }
}
