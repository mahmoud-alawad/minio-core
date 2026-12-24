<?php

namespace Minio\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;

/**
 * LocalizationManager
 * --------------------------------------------------------------------------
 * A small, dependency-free equivalent of the core features offered by
 * packages such as mcamara/laravel-localization: locale negotiation,
 * locale persistence (session + cookie), building localized URLs for the
 * language switcher, and hreflang alternates for SEO — driven by the rich
 * per-locale metadata and behavior flags in config/localization.php.
 *
 * See SiteLocale / SiteLocaleDefault (the route middleware that resolves
 * the locale for prefixed and prefix-less routes) and the Localization
 * facade for how it is wired in.
 */
class LocalizationManager
{
    /**
     * The cookie/session key used to remember the visitor's last locale.
     */
    protected string $storageKey = 'site_locale';

    /**
     * The application's configured default locale.
     *
     * Captured once at construction time. It cannot be re-derived from
     * config('app.locale') on demand because App::setLocale() overwrites
     * that key with the locale of the current request.
     */
    protected string $defaultLocale;

    public function __construct(string $defaultLocale)
    {
        $this->defaultLocale = $defaultLocale;
    }

    /*
    |--------------------------------------------------------------------------
    | Basic accessors
    |--------------------------------------------------------------------------
    */

    /**
     * @return array<int, string>
     */
    public function getSupportedLocales(): array
    {
        return \array_keys(config('localization.supportedLocales', []));
    }

    public function getDefaultLocale(): string
    {
        return $this->defaultLocale;
    }

    public function getCurrentLocale(): string
    {
        return App::getLocale();
    }

    public function isSupported(?string $locale): bool
    {
        return $locale !== null && in_array($locale, $this->getSupportedLocales(), true);
    }

    public function isDefaultLocale(?string $locale = null): bool
    {
        return ($locale ?? $this->getCurrentLocale()) === $this->getDefaultLocale();
    }

    /**
     * Full metadata for a locale (name, native, script, regional, dir), as
     * configured in config/localization.php.
     *
     * @return array<string, string>
     */
    public function meta(string $locale): array
    {
        return config("localization.supportedLocales.{$locale}", []);
    }

    /**
     * Display label for the language switcher — the locale's own native
     * name (e.g. "italiano", "English", "العربية").
     */
    public function label(string $locale): string
    {
        return $this->meta($locale)['native']
            ?? $this->meta($locale)['name']
            ?? strtoupper($locale);
    }

    public function isRtl(?string $locale = null): bool
    {
        $locale ??= $this->getCurrentLocale();

        return ($this->meta($locale)['dir'] ?? 'ltr') === 'rtl';
    }

    public function direction(?string $locale = null): string
    {
        return $this->isRtl($locale) ? 'rtl' : 'ltr';
    }

    /**
     * The BCP 47 language tag for the <html lang="..."> attribute, built
     * from the locale's "regional" metadata (e.g. "en_GB" -> "en-GB").
     * Falls back to the bare locale code if no metadata is configured.
     */
    public function bcp47(?string $locale = null): string
    {
        $locale ??= $this->getCurrentLocale();

        $regional = $this->meta($locale)['regional'] ?? null;

        return $regional ? str_replace('_', '-', $regional) : $locale;
    }

    /*
    |--------------------------------------------------------------------------
    | Behavior flags
    |--------------------------------------------------------------------------
    */

    public function hidesDefaultLocaleInURL(): bool
    {
        return (bool) config('localization.hideDefaultLocaleInURL', false);
    }

    public function usesAcceptLanguageHeader(): bool
    {
        return (bool) config('localization.useAcceptLanguageHeader', true);
    }

    /*
    |--------------------------------------------------------------------------
    | Setting the locale
    |--------------------------------------------------------------------------
    */

    /**
     * Applies a locale application-wide and remembers it for next time
     * (session for the current visit, cookie for return visits).
     */
    public function setLocale(string $locale): void
    {
        if (! $this->isSupported($locale)) {
            $locale = $this->getDefaultLocale();
        }

        App::setLocale($locale);

        session([$this->storageKey => $locale]);

        Cookie::queue(Cookie::forever($this->storageKey, $locale));
    }

    /*
    |--------------------------------------------------------------------------
    | Negotiation
    |--------------------------------------------------------------------------
    |
    | Only used when hideDefaultLocaleInURL is false, which is the only
    | case where "/" has no content of its own and has to redirect a
    | first-time visitor to "/{locale}". When hideDefaultLocaleInURL is
    | true, "/" always serves the default locale directly instead.
    |
    */

    /**
     * Resolves the best locale for a request that doesn't specify one in
     * the URL, in priority order:
     *
     *   1. Previously chosen locale stored in the session
     *   2. Previously chosen locale stored in a cookie (return visit)
     *   3. Best match from the browser's Accept-Language header
     *      (skipped entirely when useAcceptLanguageHeader is false)
     *   4. The application's default locale
     */
    public function negotiate(Request $request): string
    {
        $fromSession = session($this->storageKey);

        if ($this->isSupported($fromSession)) {
            return $fromSession;
        }

        $fromCookie = $request->cookie($this->storageKey);

        if ($this->isSupported($fromCookie)) {
            return $fromCookie;
        }

        if ($this->usesAcceptLanguageHeader()) {
            $fromBrowser = $this->negotiateFromBrowser($request);

            if ($this->isSupported($fromBrowser)) {
                return $fromBrowser;
            }
        }

        return $this->getDefaultLocale();
    }

    /**
     * Picks the first supported locale listed in the browser's
     * "Accept-Language" header, ignoring quality weights and regional
     * suffixes (e.g. "en-US" matches the supported locale "en").
     */
    protected function negotiateFromBrowser(Request $request): ?string
    {
        $header = $request->server('HTTP_ACCEPT_LANGUAGE');

        if (empty($header)) {
            return null;
        }

        $preferred = \array_map(
            fn(string $part) => strtolower(trim(explode(';', $part)[0])),
            explode(',', $header)
        );

        foreach ($preferred as $tag) {
            $short = substr($tag, 0, 2);

            if ($this->isSupported($short)) {
                return $short;
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | URL building (language switcher)
    |--------------------------------------------------------------------------
    */

    /**
     * Builds the URL for switching the current page to another locale.
     *
     * - If a translatable model + attribute is given (e.g. the Page being
     *   viewed and its "slug" attribute), the translated slug for the
     *   target locale is used, so switching language keeps you on the
     *   equivalent page instead of bouncing to the homepage.
     * - Otherwise it falls back to that locale's homepage.
     * - When hideDefaultLocaleInURL is true and the target locale is the
     *   default one, the prefix-less route ("home"/"pages.show") is used;
     *   every other locale (or every locale, if the flag is off) uses the
     *   "{locale}"-prefixed route.
     */
    public function getLocalizedURL(
        string $locale,
        ?Model $translatable = null,
        string $slugAttribute = 'slug',
    ): string {
        if (! $this->isSupported($locale)) {
            $locale = $this->getDefaultLocale();
        }

        $slug = null;

        if ($translatable && method_exists($translatable, 'fullPath')) {
            // Pages carry a parent/child hierarchy: the URL must be the
            // full nested path ("parent-slug/child-slug"), not just the
            // page's own slug.
            $slug = $translatable->fullPath($locale);
        } elseif ($translatable && method_exists($translatable, 'getTranslation')) {
            $slug = $translatable->getTranslation($slugAttribute, $locale, false);
        }

        $useBareRoute = $this->hidesDefaultLocaleInURL() && $this->isDefaultLocale($locale);

        if ($useBareRoute) {
            return $slug ? route('pages.show', ['slug' => $slug]) : route('home');
        }

        $routeSuffix = $this->hidesDefaultLocaleInURL() ? '.localized' : '';

        return $slug
            ? route("pages.show{$routeSuffix}", ['locale' => $locale, 'slug' => $slug])
            : route("home{$routeSuffix}", ['locale' => $locale]);
    }

    /**
     * Alternate URLs for every supported locale, keyed by locale — handy
     * for both the language switcher and <link rel="alternate" hreflang>
     * SEO tags.
     *
     * @return array<string, string>
     */
    public function alternates(?Model $translatable = null, string $slugAttribute = 'slug'): array
    {
        $urls = [];

        foreach ($this->getSupportedLocales() as $locale) {
            $urls[$locale] = $this->getLocalizedURL($locale, $translatable, $slugAttribute);
        }

        return $urls;
    }
}
