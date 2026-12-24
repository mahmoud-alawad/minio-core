<?php

namespace Minio\Services\Admin;

use Illuminate\Support\Facades\Auth;
use Minio\Facades\Cms;
use UnexpectedValueException;

/**
 * Resolves the admin sidebar navigation from config/admin.php.
 *
 * Navigation items either declare their metadata inline or reference a CRUD
 * resource by key (['resource' => 'users']) — in the latter case the label,
 * icon, route pattern, permission and module toggle are all inherited from
 * config('admin.resources'). This service then renders each item against the
 * runtime state that can't live in config: which CMS modules are enabled
 * (config/cms.php) and what the current user is allowed to see. The result
 * is a flat, label-translated list of sections for the sidebar template.
 */
class AdminMenu
{
    /**
     * @return array<int, array{
     *     label: string,
     *     items: array<int, array{label: string, icon: string, route: array, url: string, active: bool, children: array}>
     * }>
     */
    public function build(array $modules = []): array
    {
        $modules = $modules ?: (array) config('cms.modules', []);

        $sections = [];

        $navigation = Cms::applyFilters('admin.navigation', (array) config('admin.navigation', []));

        if (! is_array($navigation)) {
            throw new UnexpectedValueException('The [admin.navigation] filter must return an array of sections.');
        }

        foreach ($navigation as $section) {
            $items = $this->enabledItems($section['items'] ?? [], $modules);

            if (count($items) === 0) {
                continue;
            }

            $sections[] = [
                'label' => __($section['label'] ?? ''),
                'items' => $items,
            ];
        }

        $sections = Cms::applyFilters('admin.menu', $sections);

        if (! is_array($sections)) {
            throw new UnexpectedValueException('The [admin.menu] filter must return an array of sections.');
        }

        return $sections;
    }

    /**
     * @param  array<string|int, mixed>  $items
     * @param  array<string, bool>  $modules
     * @return array<int, array{label: string, icon: string, route: array, url: string, active: bool, children: array}>
     */
    private function enabledItems(array $items, array $modules): array
    {
        $enabled = [];

        foreach ($items as $item) {
            // Items may be a Laravel-style ['children' => [...]] group whose
            // own label/icon is optional; children are rendered underneath it.
            $children = null;

            if (is_array($item) && isset($item['children']) && is_array($item['children'])) {
                $children = $this->enabledItems($item['children'], $modules);

                $group = $this->resolve(
                    array_merge($item, ['children' => null])
                );

                if (count($children) === 0 && $group === null) {
                    continue;
                }

                $route = (array) ($group['route'] ?? []);
                $url = $group['url'] ?? null;

                if ($url === null && count($children) > 0) {
                    $url = $children[0]['url'] ?? null;
                }

                $enabled[] = [
                    'label' => __($group['label'] ?? ''),
                    'icon' => $group['icon'] ?? 'folder',
                    'route' => $route,
                    'url' => $url,
                    'active' => $this->isActive($route)
                        || collect($children)->contains(fn ($c) => $c['active']),
                    'children' => $children,
                ];

                continue;
            }

            $definition = $this->resolve($item);

            if ($definition === null) {
                continue;
            }

            if (! $this->isEnabled($definition, $modules)) {
                continue;
            }

            $route = $this->routePatterns($definition);
            $url = $definition['url'] ?? $this->resourceIndexUrl($definition);

            $enabled[] = [
                'label' => __($definition['label'] ?? ''),
                'icon' => $definition['icon'] ?? 'circle',
                'route' => $route,
                'url' => $url,
                'active' => $this->isActive($route),
                'children' => [],
            ];
        }

        return $enabled;
    }

    /**
     * Normalizes a nav item. Items declared as ['resource' => 'users'] (or
     * a bare 'users' string) are merged with their CRUD resource definition
     * from config('admin.resources').
     *
     * @return array<string, mixed>|null
     */
    private function resolve(mixed $item): ?array
    {
        if (is_string($item)) {
            return $this->resource($item);
        }

        if (! is_array($item)) {
            return null;
        }

        if (isset($item['resource'])) {
            $resource = $this->resource($item['resource']);

            if ($resource === null) {
                return null;
            }

            return array_merge($resource, $item);
        }

        return $item;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function resource(mixed $key): ?array
    {
        if (! is_string($key)) {
            return null;
        }

        return (array) config("admin.resources.{$key}", []) ?: null;
    }

    /**
     * Defaults an inline item lacking an explicit URL, using its route-name
     * prefix followed by ".index".
     *
     * @param  array<string, mixed>  $definition
     */
    private function resourceIndexUrl(array $definition): ?string
    {
        return isset($definition['name'])
            ? "admin.{$definition['name']}.index"
            : null;
    }

    /**
     * Route-name patterns that mark an item as the current one. Resource
     * items don't declare any, so they default to every route of the
     * resource (admin.roles.index, admin.roles.edit, ...); without this no
     * entry was ever highlighted as active.
     *
     * @param  array<string, mixed>  $definition
     * @return array<int, string>
     */
    private function routePatterns(array $definition): array
    {
        $route = (array) ($definition['route'] ?? []);

        if ($route === [] && isset($definition['name'])) {
            $route = ["admin.{$definition['name']}.*"];
        }

        return $route;
    }

    /**
     * A nav item is rendered only when its CMS module is enabled (when one
     * is declared) and, when a permission is declared, the current user
     * holds it. Super-admins short-circuit in User::hasPermission().
     *
     * @param  array<string, mixed>  $item
     * @param  array<string, bool>  $modules
     */
    private function isEnabled(array $item, array $modules): bool
    {
        if (isset($item['module']) && ($modules[$item['module']] ?? true) === false) {
            return false;
        }
        /** @var \App\Models\User|null $user */
        $user = Auth::user();

        if (! empty($item['permission'])) {
            return $user && $user->hasPermission($item['permission']);
        }

        return true;
    }

    /**
     * @param  array<int, string>  $route
     */
    private function isActive(array $route): bool
    {
        foreach ($route as $pattern) {
            if (request()->routeIs($pattern)) {
                return true;
            }
        }

        return false;
    }
}
