<?php

namespace Minio\Http\Middleware;

use Minio\Services\LocalizationManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applied to the prefix-less route group used when
 * config('localization.hideDefaultLocaleInURL') is true: these routes
 * (e.g. "/" and "/about-us") have no {locale} segment at all, so they
 * always serve the application's default locale — that is the entire
 * point of hiding it from the URL in the first place.
 */
class SiteLocaleDefault
{
    public function __construct(protected LocalizationManager $localization)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $this->localization->setLocale($this->localization->getDefaultLocale());

        return $next($request);
    }
}
