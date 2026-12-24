<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Minio\Http\Controllers\Controller;
use Minio\Models\Form;
use Minio\Models\Media;
use Minio\Models\Menu;
use Minio\Models\Page;
use Minio\Services\Search\SearchGroup;
use Minio\Services\Search\SearchResult;

/**
 * Backs the Cmd/Ctrl+K palette: a few matches per resource the user may view,
 * each with the admin path to open it.
 */
class SearchController extends Controller
{
    private const LIMIT = 6;

    public function __invoke(Request $request): JsonResponse
    {
        $needle = mb_strtolower(trim((string) $request->query('q', '')));

        if (mb_strlen($needle) < 2) {
            return response()->json(['groups' => []]);
        }

        $user = $request->user();
        $prefix = '/'.trim((string) config('cms.admin_prefix', 'admin'), '/');

        $groups = array_filter([
            $user->hasPermission('pages.view') ? new SearchGroup('pages', $this->pages($needle, $prefix)) : null,
            $user->hasPermission('media.view') ? new SearchGroup('media', $this->media($needle, $prefix)) : null,
            $user->hasPermission('menus.view') ? new SearchGroup('menus', $this->menus($needle, $prefix)) : null,
            $user->hasPermission('forms.view') ? new SearchGroup('forms', $this->forms($needle, $prefix)) : null,
        ], fn (?SearchGroup $group) => $group !== null && $group->items !== []);

        return response()->json(['groups' => array_map(fn (SearchGroup $group) => $group->toArray(), array_values($groups))]);
    }

    /**
     * @return array<int, SearchResult>
     */
    private function pages(string $needle, string $prefix): array
    {
        $locale = app()->getLocale();

        return Page::query()->latest('updated_at')->get()
            ->filter(fn (Page $page) => collect((array) $page->getTranslations('title'))->merge((array) $page->getTranslations('slug'))
                ->contains(fn ($value) => is_string($value) && str_contains(mb_strtolower($value), $needle)))
            ->take(self::LIMIT)
            ->map(fn (Page $page) => new SearchResult(
                (string) ($page->getTranslation('title', $locale) ?: $this->translated($page->getTranslations('title'))),
                '/'.$page->fullPath($locale),
                "{$prefix}/pages/{$page->id}/edit",
            ))->values()->all();
    }

    /**
     * @return array<int, SearchResult>
     */
    private function media(string $needle, string $prefix): array
    {
        return Media::query()->where('name', 'like', "%{$needle}%")->latest('id')->limit(self::LIMIT)->get()
            ->map(fn (Media $media) => new SearchResult($media->name, (string) $media->mime_type, "{$prefix}/media?focus={$media->id}"))
            ->all();
    }

    /**
     * @return array<int, SearchResult>
     */
    private function menus(string $needle, string $prefix): array
    {
        return Menu::all()
            ->filter(fn (Menu $menu) => str_contains(mb_strtolower($this->translated($menu->getTranslations('name'))), $needle) || str_contains(mb_strtolower((string) $menu->slug), $needle))
            ->take(self::LIMIT)
            ->map(fn (Menu $menu) => new SearchResult($this->translated($menu->getTranslations('name')), (string) $menu->slug, "{$prefix}/menus/{$menu->id}/edit"))
            ->values()->all();
    }

    /**
     * @return array<int, SearchResult>
     */
    private function forms(string $needle, string $prefix): array
    {
        return Form::query()
            ->where(fn ($query) => $query->where('key', 'like', "%{$needle}%")->orWhere('title', 'like', "%{$needle}%"))
            ->limit(self::LIMIT)->get()
            ->map(fn (Form $form) => new SearchResult((string) $form->title, (string) $form->key, "{$prefix}/forms/{$form->id}/edit"))
            ->all();
    }

    /**
     * @param  array<string, string>|string  $value
     */
    private function translated(array|string $value): string
    {
        return is_array($value) ? (string) (($value[app()->getLocale()] ?? null) ?: (reset($value) ?: '')) : $value;
    }
}
