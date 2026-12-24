<?php

namespace Minio\Http\Middleware;

use Minio\Services\LocalizationManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Resolves and applies the locale for the public-facing website from the
 * {locale} route segment (e.g. /it/, /en/about-us, /ar/...).
 *
 * The route itself already restricts {locale} to the supported locales
 * (see routes/web.php), so by the time this middleware runs the value is
 * guaranteed to be valid — but we double check defensively in case the
 * middleware is ever reused on a route without that constraint.
 */
class SiteLocale
{
    public function __construct(protected LocalizationManager $localization)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');

        if (! $this->localization->isSupported($locale)) {
            abort(404);
        }

        $this->localization->setLocale($locale);

        return $next($request);
    }
}

