<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Minio\Enums\ContentMode;
use Minio\Enums\PageStatus;
use Minio\Events\PagePublished;
use Minio\Events\PageStatusChanged;
use Minio\Events\PageUnpublished;
use Minio\Services\LocalizationManager;
use Minio\Services\Pages\RedirectRecorder;
use Minio\Support\BlockRegistry;
use Minio\Traits\HasCustomFields;
use Minio\Traits\HasRevisions;
use Minio\Traits\HasTranslations;

class Page extends Model
{
    use HasCustomFields;
    use HasFactory;
    use HasRevisions;
    use HasTranslations;
    use SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'parent_id',
        'content',
        'thumbnail',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'canonical_url',
        'robots',
        'status',
        'published_at',
        'unpublish_at',
        'created_by',
    ];

    /**
     * Translatable attributes.
     */
    protected array $translatable = [
        'title',
        'slug',
        'thumbnail',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'canonical_url',
    ];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'slug' => 'array',
            'thumbnail' => 'array',
            'meta_title' => 'array',
            'meta_description' => 'array',
            'meta_keywords' => 'array',
            'canonical_url' => 'array',
            'content' => 'array',

            'robots' => 'string',
            'status' => 'string',
            'published_at' => 'datetime',
            'unpublish_at' => 'datetime',
            'draft' => 'array',
            'draft_saved_at' => 'datetime',
            'published_announced_at' => 'datetime',
        ];
    }

    /**
     * "blocks" (block builder) or
     * "builder" (visual GrapesJS page builder).
     * Both branches are kept in storage regardless of the active mode, so
     * switching back and forth in the admin never loses previously edited
     * content.
     */
    public function contentMode(): string
    {
        return ContentMode::normalize($this->content['mode'] ?? null)->value;
    }

    /**
     * Output of the visual page builder for the given (or current) locale.
     *
     * @return array{html: string, css: string}
     */
    public function builderContent(?string $locale = null): array
    {
        $builder = $this->content['builder'] ?? [];
        $entry = $builder[$locale ?? app()->getLocale()] ?? $builder[config('app.fallback_locale')] ?? [];

        return [
            'html' => (string) ($entry['html'] ?? ''),
            'css' => (string) ($entry['css'] ?? ''),
        ];
    }

    /**
     * The page's blocks, each resolved to a single locale: translatable
     * block fields (as defined on the block's BlockType) return the
     * localized string, everything else is passed through as-is.
     *
     * @return array<int, array{type: ?string, data: array<string, mixed>}>
     */
    public function contentBlocks(?string $locale = null): array
    {
        $blocks = $this->content['blocks'] ?? [];

        if (empty($blocks)) {
            return [];
        }

        $blockTypes = app(BlockRegistry::class);

        return collect($blocks)
            ->map(function ($block) use ($blockTypes, $locale) {
                $block = is_array($block) ? $block : [];
                $fields = $blockTypes->fields($block['type'] ?? null);
                $data = $block['data'] ?? [];

                $resolved = [];

                foreach ($data as $name => $value) {
                    $isTranslatable = ($fields[$name]['translatable'] ?? false) === true;

                    $resolved[$name] = ($isTranslatable && is_array($value))
                        ? $this->resolveContentLocale($value, $locale)
                        : $value;
                }

                return [
                    'type' => $block['type'] ?? null,
                    'data' => $resolved,
                ];
            })
            ->all();
    }

    /**
     * Same locale-with-fallback resolution as HasTranslations::getTranslation(),
     * but for arbitrary translation maps that aren't a whole model attribute
     * (the content column stores several of these nested inside itself).
     */
    protected function resolveContentLocale(array $translations, ?string $locale = null): ?string
    {
        $locale ??= app()->getLocale();

        if (array_key_exists($locale, $translations) && $translations[$locale] !== null) {
            return $translations[$locale];
        }

        $fallback = config('app.fallback_locale');

        if (array_key_exists($fallback, $translations) && $translations[$fallback] !== null) {
            return $translations[$fallback];
        }

        return null;
    }

    /**
     * Bookkeeping that is not content: kept out of version snapshots.
     *
     * @return array<int, string>
     */
    protected function revisionExcluded(): array
    {
        return ['id', 'created_at', 'updated_at', 'deleted_at', 'draft', 'draft_saved_at', 'draft_by', 'published_announced_at'];
    }

    /**
     * Publishing a page without an explicit date stamps it with now(),
     * regardless of whether it happens through the admin panel or any
     * other write path. After a save, the status events are dispatched.
     */
    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            if ($page->status === PageStatus::Published->value && ! $page->published_at) {
                $page->published_at = now();
            }
        });

        static::created(function (Page $page) {
            PageStatusChanged::dispatch($page, null, (string) $page->status);
        });

        static::updating(function (Page $page) {
            if ($page->isDirty(['slug', 'parent_id'])) {
                app(RedirectRecorder::class)->snapshot($page);
            }
        });

        static::updated(function (Page $page) {
            app(RedirectRecorder::class)->record($page);

            if (! $page->wasChanged('status')) {
                return;
            }

            $from = $page->getOriginal('status');

            PageStatusChanged::dispatch($page, $from, (string) $page->status);

            if ($from === PageStatus::Published->value) {
                // Allow PagePublished to fire again if it is republished.
                $page->forceFill(['published_announced_at' => null])->saveQuietly();

                PageUnpublished::dispatch($page);
            }
        });

        static::saved(function (Page $page) {
            $page->announcePublished();
        });
    }

    /**
     * Public URL paths per locale for this page and every descendant, keyed
     * by page id ("/about", "/en/about"), honouring the hidden default locale.
     *
     * @return array<int, array<string, string>>
     */
    public function subtreePublicPaths(): array
    {
        $this->unsetRelation('parent');

        $paths = [$this->getKey() => $this->publicPaths()];

        foreach ($this->children()->get() as $child) {
            $paths += $child->subtreePublicPaths();
        }

        return $paths;
    }

    /**
     * @return array<string, string>
     */
    public function publicPaths(): array
    {
        $localization = app(LocalizationManager::class);
        $paths = [];

        foreach ($localization->getSupportedLocales() as $locale) {
            $slug = trim((string) $this->getTranslation('slug', $locale, false), '/');

            if ($slug === '') {
                continue;
            }

            $prefix = $localization->hidesDefaultLocaleInURL() && $localization->getDefaultLocale() === $locale ? '' : '/'.$locale;
            $paths[$locale] = $prefix.'/'.$this->fullPath($locale);
        }

        return $paths;
    }

    /**
     * Pages that are live for everybody: status "published" and the
     * publication date (if any) reached.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->viewable([PageStatus::Published->value]);
    }

    /**
     * Pages reachable on the public site: by default published and private
     * ones (private pages are reachable by link but not listed), with the
     * publication date reached.
     *
     * @param  array<int, string>|null  $statuses
     */
    public function scopeViewable(Builder $query, ?array $statuses = null): Builder
    {
        return $query
            ->whereIn('status', $statuses ?? [PageStatus::Published->value, PageStatus::Private->value])
            ->where(function (Builder $query) {
                $query
                    ->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->where(function (Builder $query) {
                $query
                    ->whereNull('unpublish_at')
                    ->orWhere('unpublish_at', '>', now());
            });
    }

    /**
     * Whether the page is published and its publication date was reached.
     */
    public function isLive(): bool
    {
        return $this->status === PageStatus::Published->value
            && ($this->published_at === null || $this->published_at->lte(now()))
            && ($this->unpublish_at === null || $this->unpublish_at->gt(now()));
    }

    /**
     * Dispatches PagePublished once for a live page. Returns whether it did.
     */
    public function announcePublished(): bool
    {
        if (! $this->exists || $this->published_announced_at !== null || ! $this->isLive()) {
            return false;
        }

        $this->forceFill(['published_announced_at' => now()])->saveQuietly();

        PagePublished::dispatch($this);

        return true;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Full nested URL path for the given (or current) locale, built by
     * walking up the parent chain and joining each ancestor's translated
     * slug with "/" (e.g. "parent-slug/child-slug").
     */
    public function fullPath(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        $segments = [];
        $page = $this;

        while ($page) {
            $segments[] = trim((string) $page->getTranslation('slug', $locale, false), '/');
            $page = $page->parent;
        }

        return implode('/', array_reverse($segments));
    }
}
