<?php

namespace Minio\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Minio\Facades\Cms;
use Minio\Models\Page;
use UnexpectedValueException;

/**
 * Finds the pages the public site shows: the homepage listing and the page
 * behind a URL path.
 *
 * Extension points (see docs/EXTENDING.md):
 *
 *   Filters  site.pages.query, site.page
 */
class PageResolver
{
    /**
     * Pages listed on the homepage: published ones, newest first.
     *
     * @return Collection<int, Page>
     */
    public function homePages(): Collection
    {
        return $this->query('home')->published()->latest('published_at')->get();
    }

    /**
     * The page behind a full nested slug path (e.g. "parent/child") for the
     * locale. Published and private pages can be reached.
     *
     * Slugs are stored as a JSON translation map (one per locale), so they
     * cannot be matched with a portable "WHERE slug = ?" across database
     * drivers. The (small) set of visible pages is loaded and the path
     * resolved in PHP.
     */
    public function resolve(string $path, string $locale): ?Page
    {
        $path = trim($path, '/');

        $page = $this->resolveByPath($this->query('show')->viewable()->get(), $path, $locale);

        $page = Cms::applyFilters('site.page', $page, $path, $locale);

        if ($page !== null && ! $page instanceof Page) {
            throw new UnexpectedValueException('The [site.page] filter must return a Page or null.');
        }

        return $page;
    }

    /**
     * @return Builder<Page>
     */
    private function query(string $purpose): Builder
    {
        $query = Cms::applyFilters('site.pages.query', Page::query(), $purpose);

        if (! $query instanceof Builder) {
            throw new UnexpectedValueException('The [site.pages.query] filter must return an Eloquent builder.');
        }

        return $query;
    }

    /**
     * Walks the slug path segment by segment, requiring each segment to
     * match a page whose parent is the page matched by the previous
     * segment (root pages have parent_id = null). This is what enforces
     * "parent-slug/child-slug" instead of matching the child's slug alone.
     *
     * @param  Collection<int, Page>  $pages
     */
    private function resolveByPath(Collection $pages, string $path, string $locale): ?Page
    {
        if ($path === '') {
            return null;
        }

        $parentId = null;
        $page = null;

        foreach (explode('/', $path) as $segment) {
            $page = $pages->first(
                fn (Page $candidate) => $candidate->parent_id == $parentId
                    && trim((string) $candidate->getTranslation('slug', $locale, false), '/') === $segment
            );

            if (! $page) {
                return null;
            }

            $parentId = $page->id;
        }

        return $page;
    }
}
