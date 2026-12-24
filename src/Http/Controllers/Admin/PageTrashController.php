<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Minio\Http\Controllers\Controller;
use Minio\Models\ActivityLog;
use Minio\Models\Page;

/**
 * Pages deleted from the list are soft-deleted: here they can be listed,
 * restored, or removed for good.
 */
class PageTrashController extends Controller
{
    public function index(): JsonResponse
    {
        $locale = app()->getLocale();

        return response()->json(['data' => Page::onlyTrashed()->latest('deleted_at')->get()->map(fn (Page $page) => [
            'id' => $page->id,
            'title' => (string) ($page->getTranslation('title', $locale) ?: collect((array) $page->getTranslations('title'))->first()),
            'status' => $page->status,
            'deleted_at' => $page->deleted_at?->toIso8601String(),
        ])->all()]);
    }

    public function restore(int $id): JsonResponse
    {
        $page = Page::onlyTrashed()->findOrFail($id);
        $page->restore();

        $this->log('restored', $page);

        return response()->json(['restored' => true]);
    }

    public function forceDelete(int $id): JsonResponse
    {
        $page = Page::onlyTrashed()->findOrFail($id);
        $this->log('deleted', $page);
        $page->forceDelete();

        return response()->json(['deleted' => true]);
    }

    private function log(string $action, Page $page): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => 'page',
            'subject_id' => (string) $page->getKey(),
            'subject_label' => mb_substr((string) collect((array) $page->getTranslations('title'))->first(), 0, 190),
            'ip_address' => request()->ip(),
        ]);
    }
}
