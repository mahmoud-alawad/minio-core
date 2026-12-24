<?php

namespace Minio\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locales = \array_keys(config(
            'localization.supportedLocales'
        ));

        $locale = session('admin_locale', config('app.locale'));

        if (! \in_array($locale, $locales, true)) {
            $locale = config('app.locale');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
