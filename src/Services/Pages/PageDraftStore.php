<?php

namespace Minio\Services\Pages;

use Illuminate\Support\Carbon;
use Minio\Models\Page;

/**
 * The editor's work in progress, kept next to the live page without touching
 * it. The payload is the form's own value object, so the editor can be
 * refilled with it exactly as it was.
 */
class PageDraftStore
{
    /**
     * @param  array<string, mixed>  $values
     */
    public function save(Page $page, array $values, int|string|null $userId): Carbon
    {
        $page->forceFill([
            'draft' => ['values' => $values],
            'draft_saved_at' => now(),
            'draft_by' => $userId,
        ])->saveQuietly();

        return $page->draft_saved_at;
    }

    public function discard(int|string $pageId): void
    {
        Page::whereKey($pageId)->update(['draft' => null, 'draft_saved_at' => null, 'draft_by' => null]);
    }
}
