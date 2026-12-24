<?php

namespace Minio\Support;

use Illuminate\Support\Facades\Route;

/**
 * Registers the standard CRUD routes (bulk-destroy + Route::resource) for
 * an admin resource declared in config/admin.php "resources".
 *
 * Because Route::resource registers "DELETE {uri}/{uri}" (destroy) and this
 * file also needs "DELETE {uri}/bulk-destroy", the bulk route MUST be
 * registered first: otherwise "users/bulk-destroy" would be captured by
 * destroy() with the id "bulk-destroy" and 404 instead of bulk-deleting.
 */
class AdminCrud
{
    /**
     * @param  array<string, mixed>  $resource
     */
    public static function register(array $resource): void
    {
        if (! isset($resource['controller'])) {
            return;
        }

        $uri = $resource['uri'];
        $name = $resource['name'] ?? $uri;
        $permission = $resource['permission'];
        $controller = $resource['controller'];
        $bulk = $resource['bulk'] ?? true;
        $only = $resource['only'] ?? null;

        if ($bulk) {
            Route::delete(
                "{$uri}/bulk-destroy",
                [$controller, 'bulkDestroy']
            )
                ->middleware("permission:{$permission}.delete")
                ->name("{$name}.bulk-destroy");
        }

        $routes = Route::resource($uri, $controller);

        if ($only !== null) {
            $routes->only($only);
        }

        $routes
            ->middlewareFor(['index', 'show'], ["permission:{$permission}.view"])
            ->middlewareFor(['create', 'store'], ["permission:{$permission}.create"])
            ->middlewareFor(['edit', 'update'], ["permission:{$permission}.update"])
            ->middlewareFor(['destroy'], ["permission:{$permission}.delete"]);
    }
}
