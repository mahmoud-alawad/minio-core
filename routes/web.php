<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Minio\Facades\Localization;
use Minio\Http\Controllers\FormSubmissionController;
use Minio\Http\Controllers\PageController;
use Minio\Http\Controllers\SitemapController;
use Minio\Services\LocalizationManager;

Route::get('sitemap.xml', SitemapController::class)->name('sitemap');

/*
|--------------------------------------------------------------------------
| Public / multilingual frontend
|--------------------------------------------------------------------------
|
| Route layout depends on config('localization.hideDefaultLocaleInURL'):
|
|   - true  (default locale hidden): the default locale is served with NO
|            {locale} prefix ("/", "/about-us" -> route "home"/"pages.show"),
|            while every other locale keeps its prefix
|            ("/en/about-us" -> route "home.localized"/"pages.show.localized").
|
|   - false (classic behavior): every locale — including the default one —
|            lives under "/{locale}/...", and "/" simply negotiates which
|            locale to redirect a first-time visitor to.
|
| LocalizationManager::getLocalizedURL() already knows which of the two
| route names to use for a given locale, so the language switcher and the
| hreflang tags don't need to care which mode is active.
|
*/

if (Localization::hidesDefaultLocaleInURL()) {
    /*
    |--------------------------------------------------------------------------
    | Non-default locales (prefixed)
    |--------------------------------------------------------------------------
    |
    | Registered FIRST: the bare "/{slug}" route below would otherwise
    | shadow them, matching "/en" as a page slug and 404ing the English
    | (or Arabic) homepage.
    |
    */

    $prefixedLocales = array_values(array_diff(
        Localization::getSupportedLocales(),
        [Localization::getDefaultLocale()]
    ));

    if (! empty($prefixedLocales)) {
        Route::prefix('{locale}')
            ->where(['locale' => implode('|', $prefixedLocales)])
            ->middleware(['site.locale', 'site.track'])
            ->group(function () {
                Route::get('/', [PageController::class, 'home'])->name('home.localized');

                Route::get('/{slug}', [PageController::class, 'show'])
                    ->where('slug', '.*')
                    ->name('pages.show.localized');
            });
    }

    // Default locale: no {locale} prefix.
    Route::middleware(['site.locale.default', 'site.track'])->group(function () {
        Route::get('/', [PageController::class, 'home'])->name('home');
    });

    /*
    |--------------------------------------------------------------------------
    | Pretty-URL catch-all (registered last)
    |--------------------------------------------------------------------------
    |
    | The bare "/{slug}" route would otherwise shadow every single-segment
    | route registered by the host application (login, register, /up, ...),
    | because Laravel matches routes in registration order. Registering it
    | in the booted callback appends it AFTER all host routes so exact
    | matches (auth, health, admin) always win.
    |
    */
    app()->booted(function () {
        Route::get('/{slug}', [PageController::class, 'show'])
            ->where('slug', '.*')
            ->middleware('site.track')
            ->name('pages.show');
    });
} else {
    Route::get('/', function (Request $request, LocalizationManager $localization) {
        return redirect("/{$localization->negotiate($request)}");
    })->name('home.redirect');

    Route::prefix('{locale}')
        ->where(['locale' => implode('|', Localization::getSupportedLocales())])
        ->middleware(['site.locale', 'site.track'])
        ->group(function () {
            Route::get('/', [PageController::class, 'home'])->name('home');

            Route::get('/{slug}', [PageController::class, 'show'])
                ->where('slug', '.*')
                ->name('pages.show');
        });
}

/*
|--------------------------------------------------------------------------
| Public form routes
|--------------------------------------------------------------------------
|
| Registered after the page routes but before the booted() fallback, so the
| "{form:key}" segment resolves against the forms table via route-model
| binding. A form is only reachable when its status is "active".
|
*/

Route::get('forms/{form:key}', [FormSubmissionController::class, 'show'])
    ->where('form', '[A-Za-z0-9_-]+')
    ->middleware('site.track')
    ->name('forms.show');

Route::post('forms/{form:key}', [FormSubmissionController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('forms.submit');
