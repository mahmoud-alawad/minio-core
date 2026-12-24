<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Minio\Facades\Localization;
use Minio\Http\Controllers\Controller;
use Minio\Models\Media;
use Minio\Models\MediaFolder;
use Minio\Services\ImageProcessor;
use Minio\Services\MediaStorage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    protected string $directory = 'uploads/media';

    public function __construct(private readonly MediaStorage $media) {}

    protected function disk(): string
    {
        return media_disk();
    }

    public function index(Request $request): JsonResponse
    {
        $search = (string) $request->query('search', '');
        $type = (string) $request->query('type', '');
        $folder = $request->query('folder');

        $items = Media::query()
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('caption', 'like', "%{$search}%")
                    ->orWhere('alt', 'like', "%{$search}%");
            }))
            ->when($type === 'image', fn ($query) => $query->where('mime_type', 'like', 'image/%'))
            ->when($type === 'video', fn ($query) => $query->where('mime_type', 'like', 'video/%'))
            ->when($type === 'audio', fn ($query) => $query->where('mime_type', 'like', 'audio/%'))
            ->when($type === 'document', fn ($query) => $query->where(function ($query) {
                $query->where('mime_type', 'like', 'application/%')->orWhere('mime_type', 'like', 'text/%');
            }))
            ->when($folder === 'root', fn ($query) => $query->whereNull('folder_id'))
            ->when(is_numeric($folder), fn ($query) => $query->where('folder_id', (int) $folder))
            ->latest()
            ->paginate(24)
            ->withQueryString();

        $counts = Media::query()->selectRaw('folder_id, count(*) as total')->groupBy('folder_id')->pluck('total', 'folder_id');

        return response()->json([
            'title' => __('media.title'),
            'items' => $items->map(fn (Media $media) => $this->toJson($media))->all(),
            'meta' => [
                'page' => $items->currentPage(),
                'last_page' => $items->lastPage(),
                'total' => $items->total(),
            ],
            'folders' => MediaFolder::query()->orderBy('name')->get()->map(fn (MediaFolder $folder) => [
                'id' => $folder->id,
                'name' => $folder->name,
                'parent_id' => $folder->parent_id,
                'count' => (int) ($counts[$folder->id] ?? 0),
            ])->all(),
            'root_count' => (int) ($counts[''] ?? $counts[0] ?? Media::whereNull('folder_id')->count()),
            'locales' => Localization::getSupportedLocales(),
            'abilities' => [
                'create' => (bool) $request->user()?->hasPermission('media.create'),
                'update' => (bool) $request->user()?->hasPermission('media.update'),
                'delete' => (bool) $request->user()?->hasPermission('media.delete'),
            ],
        ]);
    }

    /**
     * Alt text, caption, folder and focal point of one item.
     */
    public function update(Request $request, Media $media): JsonResponse
    {
        $data = $request->validate([
            'alt' => ['nullable', 'array'],
            'alt.*' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
            'folder_id' => ['nullable', 'integer', 'exists:media_folders,id'],
            'focal_x' => ['nullable', 'numeric', 'between:0,100'],
            'focal_y' => ['nullable', 'numeric', 'between:0,100'],
        ]);

        $focalChanged = $request->has('focal_x') && (
            (float) ($data['focal_x'] ?? 50) !== (float) ($media->focal_x ?? 50)
            || (float) ($data['focal_y'] ?? 50) !== (float) ($media->focal_y ?? 50)
        );

        $media->fill([
            ...$data,
            'alt' => array_filter((array) ($data['alt'] ?? []), fn ($text) => $text !== null && $text !== ''),
        ])->save();

        // Cropped variants follow the focal point, so they are rendered again.
        if ($focalChanged) {
            app(ImageProcessor::class)->deleteVariants($media);
            app(ImageProcessor::class)->process($media->refresh());
        }

        return response()->json(['message' => __('media.updated'), 'item' => $this->toJson($media->refresh())]);
    }

    public function move(Request $request): JsonResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:media,id'],
            'folder_id' => ['nullable', 'integer', 'exists:media_folders,id'],
        ]);

        Media::whereIn('id', $data['ids'])->update(['folder_id' => $data['folder_id'] ?? null]);

        return response()->json(['message' => __('media.moved')]);
    }

    public function storeFolder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:media_folders,id'],
        ]);

        $folder = MediaFolder::create($data);

        return response()->json(['message' => __('media.folder_created'), 'id' => $folder->id]);
    }

    public function updateFolder(Request $request, MediaFolder $folder): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);

        $folder->update($data);

        return response()->json(['message' => __('media.updated')]);
    }

    /**
     * Deleting a folder keeps its files: they (and sub-folders) move up one level.
     */
    public function destroyFolder(MediaFolder $folder): JsonResponse
    {
        $folder->media()->update(['folder_id' => $folder->parent_id]);
        $folder->children()->update(['parent_id' => $folder->parent_id]);
        $folder->delete();

        return response()->json(['message' => __('media.folder_deleted')]);
    }

    /**
     * JSON feed of media items for the "pick from library" modal used on
     * image/file form fields.
     */
    public function picker(Request $request): JsonResponse
    {
        $search = (string) $request->query('search', '');
        $page = (int) $request->query('page', 1);

        $items = Media::query()
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->where('mime_type', 'like', 'image/%')
            ->latest()
            ->paginate(24, page: $page);

        return response()->json([
            'data' => $items->map(fn (Media $media) => $this->toJson($media)),
            'has_more' => $items->hasMorePages(),
            'next_page' => $items->currentPage() + 1,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'files' => ['required', 'array'],
            'files.*' => [
                'file',
                'max:'.config('cms.uploads.max_size', 10240),
                'mimes:'.implode(',', $this->media->allowedExtensions()),
            ],
        ]);

        $created = [];
        $disk = $this->disk();

        foreach ($request->file('files', []) as $file) {
            $created[] = $this->media->store($file, $this->directory, $disk, verifyMime: true);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'data' => collect($created)->map(fn (Media $media) => $this->toJson($media)),
            ]);
        }

        return redirect()
            ->route('admin.media.index')
            ->with('success', __('media.uploaded'));
    }

    /**
     * @return array<string, mixed>
     */
    private function toJson(Media $media): array
    {
        return [
            'id' => $media->id,
            'name' => $media->name,
            'url' => $media->url(),
            'size' => $media->size,
            'thumb_url' => $media->url('thumb'),
            'is_image' => $media->isImage(),
            'mime_type' => $media->mime_type,
            'alt' => (object) ($media->alt ?? []),
            'caption' => $media->caption,
            'width' => $media->width,
            'height' => $media->height,
            'focal_x' => $media->focal_x,
            'focal_y' => $media->focal_y,
            'folder_id' => $media->folder_id,
            'variants' => collect($media->variants ?? [])->map(fn ($variant) => media_url($variant['path'], $media->disk))->all(),
        ];
    }

    public function destroy(Media $media): RedirectResponse|JsonResponse
    {
        if (! $this->media->delete($media)) {
            if (request()->expectsJson()) {
                return response()->json(['message' => __('admin.delete_blocked')], 409);
            }

            return redirect()
                ->route('admin.media.index')
                ->with('error', __('admin.delete_blocked'));
        }

        if (request()->expectsJson()) {
            return response()->json(['message' => __('media.deleted')]);
        }

        return redirect()
            ->route('admin.media.index')
            ->with('success', __('media.deleted'));
    }

    /**
     * Bulk delete selected media items.
     */
    public function bulkDestroy(Request $request): RedirectResponse|JsonResponse
    {
        $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:media,id'],
        ]);

        $ids = $request->input('ids');
        $media = Media::whereIn('id', $ids)->get();

        $blocked = 0;

        foreach ($media as $item) {
            if (! $this->media->delete($item)) {
                $blocked++;
            }
        }

        if ($request->wantsJson()) {
            // The media page reloads after this call; the flash message is
            // how it learns that some items were kept.
            if ($blocked > 0) {
                session()->flash('error', __('admin.delete_blocked'));
            }

            return response()->json(['success' => $blocked === 0, 'blocked' => $blocked]);
        }

        $redirect = redirect()->route('admin.media.index');

        if ($blocked < $media->count()) {
            $redirect->with('success', __('media.deleted'));
        }

        if ($blocked > 0) {
            $redirect->with('error', __('admin.delete_blocked'));
        }

        return $redirect;
    }

    /**
     * Export selected media items as a ZIP archive.
     */
    public function export(Request $request): BinaryFileResponse|StreamedResponse|JsonResponse|RedirectResponse
    {
        $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:media,id'],
        ]);

        $ids = $request->input('ids');
        $media = Media::whereIn('id', $ids)->get();

        if ($media->isEmpty()) {
            if ($request->wantsJson()) {
                return response()->json(['error' => 'No media found'], 404);
            }

            return redirect()->route('admin.media.index');
        }

        // Single file: download directly
        if ($media->count() === 1) {
            /** @var Media $item */
            $item = $media->first();
            /** @var FilesystemAdapter $disk */
            $disk = Storage::disk($item->disk);

            if ($request->wantsJson()) {
                return response()->json([
                    'url' => $item->url(),
                    'name' => $item->name,
                ]);
            }

            return $disk->download($item->path, $item->name);
        }

        // Multiple files: stream as ZIP
        $tempFile = tempnam(sys_get_temp_dir(), 'media_export_');
        $zip = new \ZipArchive;

        if ($zip->open($tempFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            if ($request->wantsJson()) {
                return response()->json(['error' => 'Could not create archive'], 500);
            }

            return redirect()->route('admin.media.index');
        }

        foreach ($media as $item) {
            $content = Storage::disk($item->disk)->get($item->path);
            $zip->addFromString($item->name, $content);
        }

        $zip->close();

        $filename = 'media-export-'.now()->format('Y-m-d-His').'.zip';

        if ($request->wantsJson()) {
            /** @var FilesystemAdapter $mediaDisk */
            $mediaDisk = Storage::disk($this->disk());
            $mediaDisk->put('temp/'.$filename, file_get_contents($tempFile));
            @unlink($tempFile);

            return response()->json([
                'url' => media_url('temp/'.$filename, $this->disk()),
                'name' => $filename,
            ]);
        }

        return response()->streamDownload(function () use ($tempFile) {
            readfile($tempFile);
            @unlink($tempFile);
        }, $filename, [
            'Content-Type' => 'application/zip',
        ]);
    }
}
