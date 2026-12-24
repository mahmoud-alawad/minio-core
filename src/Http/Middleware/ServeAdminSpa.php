<?php

namespace Minio\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Minio\Http\Controllers\Admin\SpaController;
use Symfony\Component\HttpFoundation\Response;

/**
 * The admin is a single-page app served from the same URLs as its JSON
 * endpoints: a browser navigation (GET without `Accept: application/json`)
 * receives the HTML shell, while the app's own requests reach the controller.
 * File downloads (exports, submission files) are left to their controllers.
 */
class ServeAdminSpa
{
    /** Route-name suffixes that answer with a file or a rendered frontend page rather than a screen. */
    private const FILE_ROUTES = ['.export', '.download', '.preview'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $this->isFileRoute($request)) {
            return $next($request);
        }

        return app(PermissionMiddleware::class)->handle(
            $request,
            fn () => response(app()->call(SpaController::class)),
            'admin.access',
        );
    }

    private function isFileRoute(Request $request): bool
    {
        $name = (string) $request->route()?->getName();

        foreach (self::FILE_ROUTES as $suffix) {
            if (str_ends_with($name, $suffix)) {
                return true;
            }
        }

        return false;
    }
}
