<?php

namespace Minio\Http\Middleware;

use Minio\Models\Page;
use Minio\Models\PageVisit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Records a visit to a publicly served page (homepage, pages.show,
 * forms.show) into the page_visits table.
 *
 * A visit is only logged when:
 *   - the response is a successful 2xx (so 404s, redirects and other
 *     errors never pollute the analytics),
 *   - the request is not a health-check/asset/robots path,
 *   - the user agent does not look like a crawler/bot,
 *   - the same (ip, path) has not been seen within the last hour — this
 *     keeps refresh hunting from inflating the line chart while staying
 *     cheap: one indexed SELECT per page request.
 *
 * The page_id is resolved best-effort against the current route's slug
 * so the dashboard can join to the pages table, but the raw path is
 * stored regardless.
 */
class TrackPageVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $response->isSuccessful()) {
            return $response;
        }

        if ($this->shouldSkip($request)) {
            return $response;
        }

        $path = '/'.trim((string) $request->path(), '/');

        if ($this->wasRecentlyVisited($request, $path)) {
            return $response;
        }

        $this->record($request, $path);

        return $response;
    }

    /**
     * Paths/requests that never represent a human page view.
     */
    protected function shouldSkip(Request $request): bool
    {
        if (! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return true;
        }

        $path = $request->path();

        if ($path === '') {
            return false;
        }

        if (preg_match(
            '~(^|/)\.well-known|robots\.txt$|favicon|health|/up\b|storage/|vendor/|build/|telescope|horizon|api/|admin|livewire/~',
            $path,
        )) {
            return true;
        }

        return $this->isBot((string) $request->userAgent());
    }

    /**
     * Cheap heuristic bot detection: known crawler tokens in the UA
     * string. Missing UA (curl, servers, scripts) counts as a bot too.
     */
    protected function isBot(string $userAgent): bool
    {
        if ($userAgent === '') {
            return true;
        }

        return (bool) preg_match(
            '~bot|crawl|spider|slurp|curl|wget|python|java|httpclient|facebookexternal|headless|phantom|puppeteer|playwright|preview|monitor|uptime|checker|scrape|bingpreview|gptbot|claude|ccbot|dataforseo~i',
            $userAgent,
        );
    }

    /**
     * Approximate "one visit per (ip, path) per hour" so spamming F5
     * doesn't skew the daily totals. Indexed lookup, no session state.
     */
    protected function wasRecentlyVisited(Request $request, string $path): bool
    {
        $ip = $request->ip();

        return PageVisit::query()
            ->where('path', $path)
            ->when($ip !== null, fn ($query) => $query->where('ip', $ip))
            ->where('visited_at', '>=', now()->subHour())
            ->exists();
    }

    protected function record(Request $request, string $path): void
    {
        PageVisit::create([
            'page_id' => $this->resolvePageId($request),
            'path' => $path,
            'locale' => $request->route('locale') ?? app()->getLocale(),
            'referrer' => $this->truncate((string) $request->headers->get('referer')),
            'user_agent' => $this->truncate((string) $request->userAgent()),
            'ip' => $request->ip(),
            'visited_at' => now(),
        ]);
    }

    protected function resolvePageId(Request $request): ?int
    {
        $slug = trim((string) $request->route('slug'), '/');

        if ($slug === '') {
            return null;
        }

        $locale = $request->route('locale') ?? app()->getLocale();

        try {
            $pages = Page::query()
                ->viewable()
                ->get();
        } catch (\Throwable) {
            return null;
        }

        $parentId = null;
        $page = null;

        foreach (explode('/', $slug) as $segment) {
            $page = $pages->first(
                fn (Page $candidate) => (int) $candidate->parent_id === (int) $parentId
                    && trim((string) $candidate->getTranslation('slug', $locale, false), '/') === $segment,
            );

            if (! $page) {
                return null;
            }

            $parentId = $page->id;
        }

        return $page?->getKey();
    }

    protected function truncate(string $value, int $length = 500): ?string
    {
        if ($value === '') {
            return null;
        }

        return mb_substr($value, 0, $length);
    }
}