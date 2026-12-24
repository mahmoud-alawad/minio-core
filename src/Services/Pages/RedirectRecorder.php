<?php

namespace Minio\Services\Pages;

use Minio\Enums\PageStatus;
use Minio\Models\Page;
use Minio\Models\Redirect;

/**
 * Leaves a 301 from every old public path to the new one when a page's slug
 * or parent changes, for the page and all its descendants. Bound as a
 * singleton: snapshot() runs before the save, record() right after it.
 */
class RedirectRecorder
{
    /** @var array<int|string, array<int, array<string, string>>> */
    private array $before = [];

    public function snapshot(Page $page): void
    {
        if (! $page->isDirty(['slug', 'parent_id'])) {
            return;
        }

        $this->before[$page->getKey()] = Page::find($page->getKey())?->subtreePublicPaths() ?? [];
    }

    public function record(Page $page): void
    {
        $before = $this->before[$page->getKey()] ?? null;
        unset($this->before[$page->getKey()]);

        if ($before === null || ! $this->shouldRedirect($page)) {
            return;
        }

        foreach ((Page::find($page->getKey()) ?? $page)->subtreePublicPaths() as $id => $after) {
            foreach ($before[$id] ?? [] as $locale => $old) {
                if (isset($after[$locale]) && $after[$locale] !== $old) {
                    Redirect::remember($old, $after[$locale]);
                }
            }
        }
    }

    /** Draft and archived pages have no public URL worth redirecting from. */
    private function shouldRedirect(Page $page): bool
    {
        return $page->isLive() || $page->status === PageStatus::Private->value || $page->wasChanged('status');
    }
}
