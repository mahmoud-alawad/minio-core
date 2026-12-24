<?php

namespace Minio\\Http\\Controllers;

use Illuminate\\Contracts\\View\\View;
use Illuminate\\Http\\RedirectResponse;
use Illuminate\\Http\\Request;
use Minio\\Facades\\Cms;
use Minio\\Facades\\Localization;
use Minio\\Models\\Redirect;
use Minio\\Services\\CollectionViewResolver;
use Minio\\Services\\PageResolver;
use UnexpectedValueException;

/**
 * Extension points (see docs/EXTENDING.md):
 *
 *   Filters  site.pages.query, site.page (see PageResolver),
 *            site.home.view, site.home.data, site.page.view, site.page.data
 */
class PageController extends Controller
{
    public function __construct(
        private readonly PageResolver $pages,
        private readonly CollectionViewResolver $collectionViews,
    ) {}

    /**
     * Frontend homepage: a simple listing of the currently published pages.
     */
    public function home(): View
    {
        return $this->render('site.home', ['pages' => $this->pages->homePages()], 'home');
    }

    /**
     * Displays a single page by its full nested slug path (e.g.
     * "parent-slug/child-slug"), translated for the current locale.
     * Published pages are listed publicly; private pages are only
     * reachable via a direct link.
     */
    public function show(Request $request): View|RedirectResponse
    {
        $locale = $request->route('locale')
            ?? Localization::getDefaultLocale();

        if ($redirect = Redirect::matching('/'.$request->path())) {
            $redirect->increment('hits');

            return redirect()->away($this->redirectTarget($redirect), $redirect->status_code);
        }

        $page = $this->pages->resolve((string) $request->route('slug'), $locale);

        abort_if(! $page, 404);

        $view = $this->collectionViews->resolve('pages', 'show', 'site.show');

        return $this->render($view, ['page' => $page], 'page');
    }

    private function redirectTarget(Redirect $redirect): string
    {
        return preg_match('#^https?://#i', $redirect->to_path) ? $redirect->to_path : url($redirect->to_path);
    }

    /**
     * Renders the view, after the "site.{key}.view" and "site.{key}.data"
     * filters had the chance to swap the template or add variables.
     *
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, array $data, string $key): View
    {
        $view = Cms::applyFilters("site.{$key}.view", $view, $data);

        if (! is_string($view)) {
            throw new UnexpectedValueException("The [site.{$key}.view] filter must return a view name.");
        }

        $data = Cms::applyFilters("site.{$key}.data", $data, $view);

        if (! is_array($data)) {
            throw new UnexpectedValueException("The [site.{$key}.data] filter must return an array.");
        }

        return view($view, $data);
    }
}
