<?php

namespace Minio\Http\Controllers\Api;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Minio\Enums\PageStatus;
use Minio\Http\Controllers\Controller;
use Minio\Http\Resources\Api\MediaResource;
use Minio\Http\Resources\Api\MenuResource;
use Minio\Http\Resources\Api\PageResource;
use Minio\Models\ApiToken;
use Minio\Models\Media;
use Minio\Models\Menu;
use Minio\Models\Page;
use Minio\Services\PageResolver;

/**
 * Read-only JSON API over the CMS content, for headless front ends. Anonymous
 * callers see what the public site shows; a token holding the "drafts"
 * ability also sees unpublished pages.
 */
class ContentApiController extends Controller
{
    public function __construct(private readonly PageResolver $pages) {}

    public function pages(Request $request): AnonymousResourceCollection
    {
        $this->applyLocale($request);

        $query = $this->pageQuery($request)->orderByDesc('updated_at');

        if ($request->filled('parent')) {
            $query->where('parent_id', $request->integer('parent'));
        }

        $paginator = $query->paginate(min(max($request->integer('per_page', 15), 1), 100));

        if ($request->filled('search')) {
            $needle = mb_strtolower((string) $request->input('search'));
            $paginator->setCollection($paginator->getCollection()->filter(
                fn (Page $page) => str_contains(mb_strtolower((string) $page->getTranslation('title', app()->getLocale())), $needle)
            )->values());
        }

        return PageResource::collection($paginator);
    }

    public function page(Request $request, string $identifier): PageResource|JsonResponse
    {
        $locale = $this->applyLocale($request);

        $page = ctype_digit($identifier)
            ? $this->pageQuery($request)->whereKey((int) $identifier)->first()
            : ($this->canSeeDrafts($request) ? $this->resolveIncludingDrafts($identifier, $locale) : $this->pages->resolve($identifier, $locale));

        return $page ? new PageResource($page) : response()->json(['message' => 'Not found.'], 404);
    }

    public function menu(Request $request, string $slug): MenuResource|JsonResponse
    {
        $this->applyLocale($request);

        $menu = Menu::where('slug', $slug)->orWhere('location', $slug)->with('rootItems')->first();

        return $menu ? new MenuResource($menu) : response()->json(['message' => 'Not found.'], 404);
    }

    public function media(Request $request): AnonymousResourceCollection
    {
        $this->applyLocale($request);

        return MediaResource::collection(Media::query()->latest('id')->paginate(min(max($request->integer('per_page', 24), 1), 100)));
    }

    private function pageQuery(Request $request): Builder
    {
        $query = Page::query();

        return $this->canSeeDrafts($request)
            ? $query
            : $query->viewable([PageStatus::Published->value]);
    }

    private function resolveIncludingDrafts(string $path, string $locale): ?Page
    {
        $parentId = null;
        $page = null;

        foreach (array_filter(explode('/', trim($path, '/'))) as $segment) {
            $page = Page::query()
                ->where('parent_id', $parentId)
                ->get()
                ->first(fn (Page $candidate) => $candidate->getTranslation('slug', $locale, false) === $segment);

            if (! $page) {
                return null;
            }

            $parentId = $page->id;
        }

        return $page;
    }

    private function canSeeDrafts(Request $request): bool
    {
        /** @var ApiToken|null $token */
        $token = $request->attributes->get('api_token');

        return $token?->can('drafts') ?? false;
    }

    private function applyLocale(Request $request): string
    {
        $supported = array_keys((array) config('localization.supportedLocales', []));
        $locale = (string) $request->query('locale', app()->getLocale());

        if (in_array($locale, $supported, true)) {
            app()->setLocale($locale);
        }

        return app()->getLocale();
    }
}
