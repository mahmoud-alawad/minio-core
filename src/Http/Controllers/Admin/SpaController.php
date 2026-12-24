<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Minio\Http\Middleware\EnsureTwoFactorVerified;
use Minio\Services\Admin\AdminDashboardService;
use Minio\Services\Admin\AdminMenu;
use Minio\Services\Admin\AnalyticsService;

/**
 * Serves the React admin: an HTML shell carrying the bootstrap data (user,
 * navigation, locales, strings) and the dashboard figures as JSON. Every
 * other screen talks to the regular admin endpoints with `Accept: application/json`.
 */
class SpaController extends Controller
{
    /** Settings-style screens served by the React admin besides the CRUD resources. */
    private const SINGLETONS = ['profile', 'mail-settings', 'media', 'security'];

    public function __invoke(AdminMenu $menu): View
    {
        abort_if(request()->expectsJson(), 404);

        return view('admin.spa', [
            'bootstrap' => $this->bootstrap($menu),
        ]);
    }

    public function dashboard(AdminDashboardService $dashboard, AnalyticsService $analytics): JsonResponse
    {
        $range = in_array((int) request('range'), [7, 14, 30, 90], true)
            ? (int) request('range')
            : 30;

        $visitsByDay = $analytics->visitsByDay($range);

        return response()->json([
            'range' => $range,
            'stats' => $dashboard->stats(),
            'labels' => $visitsByDay->keys(),
            'visits' => $visitsByDay->values(),
            'totalViews' => $analytics->totalVisits($range),
            'prevViews' => $analytics->previousPeriodVisits($range),
            'topPages' => $analytics->topPages($range, 5),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function bootstrap(AdminMenu $menu): array
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        $prefix = '/'.trim((string) config('cms.admin_prefix', 'admin'), '/');
        $locales = (array) config('localization.supportedLocales', []);

        return [
            'app' => ['name' => config('app.name'), 'prefix' => $prefix],
            'user' => [
                'id' => $user->getKey(),
                'name' => $user->name,
                'email' => $user->email,
            ],
            'twoFactorPending' => EnsureTwoFactorVerified::isPending(request()),
            'locale' => app()->getLocale(),
            'dir' => app()->getLocale() === 'ar' ? 'rtl' : 'ltr',
            'locales' => collect($locales)
                ->map(fn ($data, $code) => ['code' => $code, 'label' => $data['native'] ?? $data['name'] ?? $code])
                ->values()
                ->all(),
            'resources' => $this->resources($prefix),
            'navigation' => $this->navigation($menu, $prefix),
            'strings' => trans('admin'),
            'extraStrings' => collect(['menus', 'media', 'forms', 'pages', 'block_types', 'field_groups', 'mail_settings', 'activity', 'security', 'redirects', 'webhooks', 'search'])
                ->mapWithKeys(fn (string $group) => [$group => trans($group)])
                ->all(),
            'mediaBase' => $this->mediaBase(),
        ];
    }

    /**
     * Resources the React admin can render with the generic list/form views.
     *
     * @return array<string, array{uri: string, name: string}>
     */
    private function resources(string $prefix): array
    {
        $modules = (array) config('cms.modules', []);
        $resources = [];

        foreach ((array) config('admin.resources', []) as $resource) {
            $module = $resource['module'] ?? null;

            if ($module !== null && ($modules[$module] ?? true) === false) {
                continue;
            }

            $resources[$resource['uri']] = [
                'uri' => $resource['uri'],
                'name' => $resource['name'],
            ];
        }

        return $resources;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function navigation(AdminMenu $menu, string $prefix): array
    {
        $resources = $this->resources($prefix);

        $convert = function (array $item) use (&$convert, $prefix, $resources): array {
            $url = $item['url'] ?? null;

            if (is_string($url) && Route::has($url)) {
                $url = route($url, [], false);
            }

            $path = is_string($url) ? $url : null;
            $relative = $path !== null && str_starts_with($path, $prefix.'/')
                ? trim(substr($path, strlen($prefix)), '/')
                : ($path === $prefix ? '' : null);

            $segment = $relative === null ? null : explode('/', $relative)[0];
            $spa = $relative === ''
                || ($segment !== null && $relative === $segment && (isset($resources[$segment]) || in_array($segment, self::SINGLETONS, true)));

            return [
                'label' => $item['label'],
                'icon' => $item['icon'] ?? 'circle',
                'to' => $spa ? $prefix.($relative === '' ? '' : '/'.$relative) : null,
                'href' => $spa ? null : $path,
                'children' => array_map($convert, $item['children'] ?? []),
            ];
        };

        return array_map(fn (array $section) => [
            'label' => $section['label'],
            'items' => array_map($convert, $section['items']),
        ], $menu->build());
    }

    /**
     * Public URL prefix of stored uploads. Local disks are made relative to
     * the current host so a dev server on another port still shows images.
     */
    private function mediaBase(): string
    {
        $base = substr(media_url('__probe__'), 0, -9);
        $app = rtrim((string) config('app.url'), '/');

        return $app !== '' && str_starts_with($base, $app.'/') ? substr($base, strlen($app)) : $base;
    }
}
