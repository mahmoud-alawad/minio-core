<?php

namespace Minio\Services\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Resolves the admin dashboard statistics from config/admin.php.
 *
 * Each stat either declares its metadata inline or references a CRUD
 * resource by key (['resource' => 'users']), inheriting its label, icon,
 * route and permission — so a resource's title/permissions live in one
 * place. The service computes the live count and filters out stats the
 * current user may not see, mirroring how the sidebar resolves
 * config('admin.navigation').
 */
class AdminDashboardService
{
    /**
     * @return array<int, array{
     *     label: string, icon: string, count: int, route: string,
     *     manage: string, active: bool
     * }>
     */
    public function stats(): array
    {
        $stats = [];

        foreach ((array) config('admin.dashboard.stats', []) as $stat) {
            $definition = $this->resolve($stat);

            if ($definition === null) {
                continue;
            }

            $permission = $definition['permission'] ?? null;
            /** @var \App\Models\User|null $user */
            $user = Auth::user();
            if ($permission && ! ($user && $user->hasPermission($permission))) {
                continue;
            }

            $model = $definition['model'] ?? null;

            if (! is_string($model) || ! is_a($model, Model::class, true)) {
                continue;
            }

            $route = $definition['route'] ?? (
                isset($definition['name']) ? "admin.{$definition['name']}.index" : null
            );

            if ($route === null) {
                continue;
            }

            $stats[] = [
                'label' => __($definition['label'] ?? ''),
                'icon' => $definition['icon'] ?? 'cube',
                'count' => $model::count(),
                'route' => $route,
                'manage' => __($definition['manage'] ?? ''),
                'active' => request()->routeIs($route),
            ];
        }

        return $stats;
    }

    /**
     * Normalizes a stat entry, merging inline overrides onto the referenced
     * CRUD resource when a "resource" key is present.
     *
     * @return array<string, mixed>|null
     */
    private function resolve(mixed $stat): ?array
    {
        if (! is_array($stat)) {
            return null;
        }

        if (! isset($stat['resource'])) {
            return $stat;
        }

        $resource = config("admin.resources.{$stat['resource']}", []);

        if (! is_array($resource) || $resource === []) {
            return null;
        }

        return array_merge($resource, $stat);
    }
}
