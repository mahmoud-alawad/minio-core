<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Minio\Enums\ContentMode;
use Minio\Enums\PageStatus;
use Minio\Facades\Localization;
use Minio\Models\ActivityLog;
use Minio\Models\Media;
use Minio\Models\Page;
use Minio\Models\Revision;
use Minio\Services\Pages\DuplicatePage;
use Minio\Services\Pages\PageDraftStore;
use Minio\Services\Pages\PagePublishingPolicy;
use Minio\Support\BlockRegistry;

class PageController extends AdminController
{
    protected ?string $ownerColumn = 'created_by';

    /** Attributes a draft can change in the preview. */
    private const DRAFT_PREVIEW_ATTRIBUTES = ['title', 'slug', 'content', 'meta_title', 'meta_description', 'meta_keywords', 'canonical_url', 'robots'];

    protected string $model = Page::class;

    protected string $title = 'pages.title';

    protected string $routeName = 'admin.pages';

    protected ?string $permissionBase = 'pages';

    protected array $columns = [
        'title' => [
            'label' => 'pages.fields.title',
            'searchable' => true,
            'sortable' => true,
            'indent' => true,
        ],

        'slug' => [
            'label' => 'pages.fields.slug',
            'searchable' => true,
            'sortable' => true,
        ],

        'thumbnail' => [
            'label' => 'pages.fields.thumbnail',
            'type' => 'image',
        ],

        'robots' => [
            'label' => 'pages.fields.robots',
            'sortable' => true,
        ],

        'status' => [
            'label' => 'pages.fields.status',
            'sortable' => true,
            'filterable' => true,
            'filter' => [
                'type' => 'select',
                'options' => [
                    'published' => 'pages.status.published',
                    'draft' => 'pages.status.draft',
                    'private' => 'pages.status.private',
                    'in_review' => 'pages.status.in_review',
                ],
            ],
        ],

        'published_at' => [
            'label' => 'pages.fields.published_at',
            'type' => 'datetime',
            'sortable' => true,
        ],

        'created_at' => [
            'label' => 'pages.fields.created_at',
            'type' => 'date',
            'sortable' => true,
        ],
    ];

    protected array $fields = [

        /*
        |--------------------------------------------------------------------------
        | Content
        |--------------------------------------------------------------------------
        */

        'title' => [
            'type' => 'text',
            'label' => 'pages.fields.title',
            'placeholder' => 'pages.placeholders.title',
            'translatable' => true,
            'tab' => 'admin.tabs.content',
            'width' => 50,
            'rules' => [
                'required',
                'string',
                'max:255',
            ],
        ],

        'slug' => [
            'type' => 'text',
            'label' => 'pages.fields.slug',
            'placeholder' => 'pages.placeholders.slug',
            'translatable' => true,
            'slugify_from' => 'title',
            'tab' => 'admin.tabs.content',
            'width' => 50,
            'rules' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
            ],
        ],

        'parent_id' => [
            'type' => 'select',
            'label' => 'pages.fields.parent',
            'tab' => 'admin.tabs.content',
            'sidebar' => true,
            'panel' => 'Settings',
            'options' => [],
            'rules' => [
                'nullable',
                'integer',
                'exists:pages,id',
            ],
        ],

        'content' => [
            'type' => 'content_builder',
            'label' => 'pages.fields.content',
            'tab' => 'admin.tabs.content',
            'rules' => [
                'nullable',
                'array',
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Thumbnail
        |--------------------------------------------------------------------------
        */

        // 'accept'/'max_size'/'locale_rules' below are placeholders
        // overwritten in applyDynamicRules() from config('cms.uploads') —
        // class property defaults can't call config().
        'thumbnail' => [
            'type' => 'image',
            'label' => 'pages.fields.thumbnail',
            'placeholder' => 'pages.placeholders.thumbnail',
            'translatable' => true,
            'tab' => 'admin.tabs.content',
            'sidebar' => true,
            'panel' => 'Featured Image',
            'accept' => '',
            'max_size' => 5120,
            'rules' => [
                'nullable',
            ],
            'locale_rules' => [
                'nullable',
                'image',
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | SEO
        |--------------------------------------------------------------------------
        */

        'meta_title' => [
            'type' => 'text',
            'label' => 'pages.fields.meta_title',
            'placeholder' => 'pages.placeholders.meta_title',
            'translatable' => true,
            'tab' => 'admin.tabs.seo',
            'rules' => [
                'nullable',
                'string',
                'max:255',
            ],
        ],

        'meta_description' => [
            'type' => 'textarea',
            'label' => 'pages.fields.meta_description',
            'placeholder' => 'pages.placeholders.meta_description',
            'translatable' => true,
            'rows' => 3,
            'tab' => 'admin.tabs.seo',
            'rules' => [
                'nullable',
                'string',
                'max:160',
            ],
        ],

        'meta_keywords' => [
            'type' => 'text',
            'label' => 'pages.fields.meta_keywords',
            'placeholder' => 'pages.placeholders.meta_keywords',
            'translatable' => true,
            'tab' => 'admin.tabs.seo',
            'rules' => [
                'nullable',
                'string',
                'max:255',
            ],
        ],

        'canonical_url' => [
            'type' => 'url',
            'label' => 'pages.fields.canonical_url',
            'placeholder' => 'pages.placeholders.canonical_url',
            'translatable' => true,
            'tab' => 'admin.tabs.seo',
            'rules' => [
                'nullable',
                'url',
                'max:255',
            ],
        ],

        'robots' => [
            'type' => 'select',
            'label' => 'pages.fields.robots',
            'tab' => 'admin.tabs.seo',
            'options' => [
                'index,follow' => 'pages.robots.index_follow',
                'index,nofollow' => 'pages.robots.index_nofollow',
                'noindex,follow' => 'pages.robots.noindex_follow',
                'noindex,nofollow' => 'pages.robots.noindex_nofollow',
            ],
            'default_value' => 'index,follow',
            'rules' => [
                'required',
                'string',
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Publication
        |--------------------------------------------------------------------------
        */

        'status' => [
            'type' => 'select',
            'label' => 'pages.fields.status',
            'description' => 'pages.descriptions.status',
            'options' => [
                'draft' => 'pages.status.draft',
                'published' => 'pages.status.published',
                'private' => 'pages.status.private',
                'in_review' => 'pages.status.in_review',
            ],
            'default_value' => 'draft',
            'tab' => 'admin.tabs.content',
            'sidebar' => true,
            'panel' => 'Publish',
            'rules' => [
                'required',
                'string',
            ],
        ],

        'published_at' => [
            'type' => 'datetime',
            'label' => 'pages.fields.published_at',
            'description' => 'pages.descriptions.published_at',
            'tab' => 'admin.tabs.content',
            'sidebar' => true,
            'panel' => 'Publish',
            'rules' => [
                'nullable',
                'date',
            ],
        ],

        'unpublish_at' => [
            'type' => 'datetime',
            'label' => 'pages.fields.unpublish_at',
            'description' => 'pages.descriptions.unpublish_at',
            'tab' => 'admin.tabs.content',
            'sidebar' => true,
            'panel' => 'Publish',
            'rules' => [
                'nullable',
                'date',
                'after:published_at',
            ],
        ],
    ];

    /**
     * Sorts and searches don't make sense on top of a parent/child tree
     * (search would strand a matched child without its parent's context;
     * sort would break up sibling groups), so the tree view only applies
     * when neither is requested — otherwise this falls back to the
     * generic flat listing.
     */
    public function index(Request $request): JsonResponse
    {
        $filtering = collect(array_keys($this->filterColumns()))
            ->contains(fn (string $name) => $request->filled($name));

        if ($filtering || $request->filled('search') || $request->filled('sort')) {
            return parent::index($request);
        }

        $locale = $this->currentLocale();

        $ordered = $this->orderHierarchically(
            $this->scopeIndexQuery(Page::query())->get(),
            $locale
        );

        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        $items = new LengthAwarePaginator(
            $ordered->forPage($currentPage, $this->perPage())->values(),
            $ordered->count(),
            $this->perPage(),
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return $this->respondIndex($items, [
            'search' => null,
            'sort' => null,
            'direction' => 'asc',
        ]);
    }

    /**
     * Depth-first parent -> children order, siblings alphabetized by
     * title. Each page gets a dynamic "depth" attribute the "title"
     * column (flagged 'indent' => true above) reads to indent its label.
     *
     * A page whose parent was soft-deleted (or otherwise missing from
     * this collection) is treated as a root, so its subtree doesn't
     * silently disappear from the list.
     *
     * @param  Collection<int, Page>  $pages
     * @return Collection<int, Page>
     */
    private function orderHierarchically(
        Collection $pages,
        string $locale,
        ?int $parentId = null,
        int $depth = 0,
        ?array $validIds = null
    ): Collection {
        $validIds ??= $pages->pluck('id')->all();

        $children = $pages
            ->filter(fn (Page $page) => $parentId === null
                ? ($page->parent_id === null || ! \in_array($page->parent_id, $validIds))
                : $page->parent_id == $parentId)
            ->sortBy(fn (Page $page) => (string) ($page->getTranslation('title', $locale) ?? ''));

        $ordered = collect();

        foreach ($children as $child) {
            $child->depth = $depth;
            $ordered->push($child);
            $ordered = $ordered->merge(
                $this->orderHierarchically($pages, $locale, $child->id, $depth + 1, $validIds)
            );
        }

        return $ordered;
    }

    /**
     * AdminController::store()/update() read $this->fields directly (they
     * don't go through viewData()), so the enum rules below must be
     * applied here too, or they'd only ever be cosmetic (display-only).
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->applyDynamicRules();

        return parent::store($request);
    }

    public function update(Request $request, int|string $id): RedirectResponse|JsonResponse
    {
        $this->applyDynamicRules();

        $response = parent::update($request, $id);

        // A normal save publishes the edit, so any pending draft is obsolete.
        Page::whereKey($id)->update(['draft' => null, 'draft_saved_at' => null, 'draft_by' => null]);

        return $response;
    }

    /**
     * Prepare CRUD data.
     */
    protected function viewData(array $data = []): array
    {
        $this->fields['parent_id']['options'] = $this->parentOptions($data['item']->id ?? null);

        $this->fields['content']['block_types'] = array_values(app(BlockRegistry::class)->definitions());

        $this->fields['content']['max_blocks'] = config('cms.content_builder.max_blocks', 0);

        $this->applyDynamicRules();

        return parent::viewData([...$data, 'duplicable' => true]);
    }

    /**
     * Renders the saved page exactly like the public site does, whatever its
     * status (drafts included), so editors can check it before publishing.
     */
    public function preview(Request $request, int|string $id): View
    {
        $page = $this->findModel($id);
        $locale = (string) $request->query('locale', Localization::getDefaultLocale());

        if ($request->boolean('draft') && is_array($page->draft)) {
            $page->forceFill(Arr::only($page->draft['values'] ?? [], self::DRAFT_PREVIEW_ATTRIBUTES))->syncOriginal();
        }

        app()->setLocale(\in_array($locale, Localization::getSupportedLocales(), true) ? $locale : Localization::getDefaultLocale());

        return view('site.show', ['page' => $page, 'isPreview' => true]);
    }

    protected function respondForm(?Model $item = null, array $extra = []): JsonResponse
    {
        $response = parent::respondForm($item, $extra);

        if ($item instanceof Page) {
            $response->setData([
                ...$response->getData(true),
                'preview_url' => route('admin.pages.preview', $item),
                'draft' => is_array($item->draft) ? [
                    'values' => $item->draft['values'] ?? [],
                    'saved_at' => $item->draft_saved_at?->toIso8601String(),
                ] : null,
                'revisions_count' => $item->revisions()->count(),
            ]);
        }

        return $response;
    }

    /**
     * Copies a page as a draft: every translation of the title and slug gets
     * a "(copy)" marker (slugs are kept unique), the publication date is
     * cleared and the custom field values come along.
     */
    public function saveDraft(Request $request, int|string $id, PageDraftStore $drafts): JsonResponse
    {
        /** @var Page $page */
        $page = $this->findModel($id);

        $values = $request->input('values');

        abort_unless(is_array($values), 422);

        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $savedAt = $drafts->save($page, $values, $user?->getKey());

        return response()->json(['message' => __('pages.draft.saved'), 'saved_at' => $savedAt->toIso8601String()]);
    }

    public function discardDraft(int|string $id, PageDraftStore $drafts): JsonResponse
    {
        $drafts->discard($this->findModel($id)->getKey());

        return response()->json(['message' => __('pages.draft.discarded')]);
    }

    /**
     * Version history, newest first.
     */
    public function revisions(int|string $id): JsonResponse
    {
        /** @var Page $page */
        $page = $this->findModel($id);
        $locale = $this->currentLocale();

        return response()->json([
            'data' => $page->revisions()->with('user')->limit(50)->get()->map(function (Revision $revision) use ($locale) {
                $snapshot = $revision->snapshot;
                $title = $snapshot['title'] ?? [];

                return [
                    'id' => $revision->getKey(),
                    'created_at' => $revision->created_at?->toIso8601String(),
                    'user' => $revision->user?->name ?? $revision->user?->email,
                    'status' => $snapshot['status'] ?? null,
                    'title' => is_array($title) ? ($title[$locale] ?? reset($title) ?: '') : (string) $title,
                    'summary' => $revision->summary,
                ];
            })->all(),
        ]);
    }

    public function restoreRevision(int|string $id, int|string $revisionId): JsonResponse
    {
        /** @var Page $page */
        $page = $this->findModel($id);
        $revision = $page->revisions()->whereKey($revisionId)->firstOrFail();

        $page->restoreRevision($revision);
        $page->recordRevision(__('pages.versions.restored_summary', ['id' => $revision->getKey()]));

        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        ActivityLog::create([
            'user_id' => $user?->getKey(),
            'action' => 'restored',
            'subject_type' => $this->resourceKey(),
            'subject_id' => (string) $page->getKey(),
            'subject_label' => (string) ($page->getTranslation('title', $this->currentLocale(), false) ?: '#'.$page->getKey()),
            'ip_address' => request()->ip(),
        ]);

        return response()->json(['message' => __('pages.versions.restored')]);
    }

    public function duplicate(Request $request, int|string $id, DuplicatePage $duplicatePage): JsonResponse
    {
        /** @var Page $source */
        $source = $this->findModel($id);

        $copy = $duplicatePage($source, $request->boolean('with_children'), $this->resourceKey());

        return response()->json(['message' => __('admin.duplicated'), 'id' => $copy->getKey()], 201);
    }

    /**
     * The admin only ever shows/submits one locale at a time, and the
     * content builder isn't a flat translatable field the generic
     * mergeTranslatableFields() pass knows how to handle — so its own
     * translations (rich text body, translatable block fields) are merged
     * here instead, or saving in Italian would wipe out the English/Arabic
     * copy. Block-level merging is keyed by each block's stable "id"
     * (assigned client-side), not its array position, since blocks can be
     * reordered/added/removed between saves.
     *
     * The "image" block fields also need resolving here: they submit a
     * picked media id (or the previous path, carried forward via a hidden
     * input) instead of an uploaded file, which UploadService only handles
     * for its own top-level image/file fields.
     */
    protected function beforeSave(array $data, ?Model $existing): array
    {
        if (isset($data['status'])) {
            /** @var \App\Models\User|null $user */
            $user = Auth::user();
            $data['status'] = app(PagePublishingPolicy::class)->resolveStatus($user, $data['status'], $existing?->status);
        }

        if (! isset($data['content']) || ! is_array($data['content'])) {
            return $data;
        }

        $data['content'] = $this->mergeContentTranslations(
            $data['content'],
            $existing instanceof Page ? $existing : null
        );

        if (isset($data['content']['blocks']) && is_array($data['content']['blocks'])) {
            $data['content']['blocks'] = $this->resolveContentBlockImages($data['content']['blocks']);

            $maxBlocks = (int) config('cms.content_builder.max_blocks', 0);

            if ($maxBlocks > 0) {
                $data['content']['blocks'] = array_slice($data['content']['blocks'], 0, $maxBlocks);
            }
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    private function mergeContentTranslations(array $content, ?Page $existing): array
    {
        $locale = $this->currentLocale();
        $existingContent = $existing?->content ?? [];

        $existingRichText = $existingContent['rich_text'] ?? [];
        $submittedRichText = is_array($content['rich_text'] ?? null) ? $content['rich_text'] : [];

        $content['rich_text'] = array_merge($existingRichText, [
            $locale => $submittedRichText[$locale] ?? null,
        ]);

        $existingBuilder = is_array($existingContent['builder'] ?? null) ? $existingContent['builder'] : [];
        $submittedBuilder = is_array($content['builder'] ?? null) ? $content['builder'] : [];
        $currentBuilder = is_array($submittedBuilder[$locale] ?? null) ? $submittedBuilder[$locale] : null;

        $content['builder'] = $currentBuilder === null
            ? $existingBuilder
            : array_merge($existingBuilder, [$locale => [
                'html' => (string) ($currentBuilder['html'] ?? ''),
                'css' => (string) ($currentBuilder['css'] ?? ''),
                'project' => (string) ($currentBuilder['project'] ?? ''),
            ]]);

        $content['mode'] = ContentMode::normalize($content['mode'] ?? null)->value;

        if (isset($content['blocks']) && is_array($content['blocks'])) {
            $blockTypes = app(BlockRegistry::class);

            $existingBlocksById = collect($existingContent['blocks'] ?? [])
                ->filter(fn ($block) => is_array($block) && ! empty($block['id']))
                ->keyBy('id');

            $content['blocks'] = collect($content['blocks'])
                ->map(function ($block) use ($blockTypes, $existingBlocksById, $locale) {
                    $block = is_array($block) ? $block : [];
                    $data = $block['data'] ?? [];
                    $existingData = $existingBlocksById->get($block['id'] ?? null)['data'] ?? [];

                    foreach ($blockTypes->fields($block['type'] ?? null) as $name => $field) {
                        if (($field['translatable'] ?? false) !== true) {
                            continue;
                        }

                        $existingTranslations = is_array($existingData[$name] ?? null) ? $existingData[$name] : [];
                        $submitted = $data[$name] ?? null;
                        $submittedValue = is_array($submitted) ? ($submitted[$locale] ?? null) : $submitted;

                        $data[$name] = array_merge($existingTranslations, [$locale => $submittedValue]);
                    }

                    $block['data'] = $data;

                    return $block;
                })
                ->all();
        }

        return $content;
    }

    /**
     * @param  array<int, mixed>  $blocks
     * @return array<int, array{id: ?string, type: ?string, data: array<string, mixed>}>
     */
    private function resolveContentBlockImages(array $blocks): array
    {
        $blockTypes = app(BlockRegistry::class);

        return collect($blocks)
            ->values()
            ->map(function ($block) use ($blockTypes) {
                $block = is_array($block) ? $block : [];
                $data = $block['data'] ?? [];

                foreach ($blockTypes->fields($block['type'] ?? null) as $name => $field) {
                    if (($field['type'] ?? null) !== 'image') {
                        continue;
                    }

                    $mediaId = $data["{$name}_media_id"] ?? null;
                    $removed = ! empty($data["{$name}_remove"]);
                    $path = $data["{$name}_path"] ?? null;

                    if (! empty($mediaId)) {
                        $path = Media::find($mediaId)?->path ?? $path;
                    } elseif ($removed) {
                        $path = null;
                    }

                    $data[$name] = $path;

                    unset($data["{$name}_media_id"], $data["{$name}_path"], $data["{$name}_remove"]);
                }

                return [
                    'id' => $block['id'] ?? null,
                    'type' => $block['type'] ?? null,
                    'data' => $data,
                ];
            })
            ->all();
    }

    private function applyDynamicRules(): void
    {
        $this->fields['robots']['rules'] = [
            'required',
            'string',
            Rule::in([
                'index,follow',
                'index,nofollow',
                'noindex,follow',
                'noindex,nofollow',
            ]),
        ];

        $this->fields['status']['rules'] = [
            'required',
            'string',
            Rule::in(PageStatus::values()),
        ];

        $imageMimes = config('cms.uploads.image_mimes', ['jpg', 'jpeg', 'png', 'webp', 'avif']);
        $imageMaxSize = config('cms.uploads.image_max_size', 5120);

        $this->fields['thumbnail']['accept'] = collect($imageMimes)
            ->map(fn (string $ext) => 'image/'.($ext === 'jpg' ? 'jpeg' : $ext))
            ->unique()
            ->implode(',');
        $this->fields['thumbnail']['max_size'] = $imageMaxSize;
        $this->fields['thumbnail']['locale_rules'] = [
            'nullable',
            'image',
            'mimes:'.implode(',', $imageMimes),
            'max:'.$imageMaxSize,
        ];
    }

    /**
     * Pages that can be assigned as parent, keyed by id (a page can't be
     * its own parent, so the current record is excluded when editing).
     *
     * @return array<int, string>
     */
    private function parentOptions(?int $excludeId = null): array
    {
        $locale = $this->currentLocale();

        return Page::query()
            ->when($excludeId, fn ($query) => $query->where('id', '!=', $excludeId))
            ->get()
            ->mapWithKeys(fn (Page $page) => [
                $page->id => $page->getTranslation('title', $locale) ?? "#{$page->id}",
            ])
            ->all();
    }
}
