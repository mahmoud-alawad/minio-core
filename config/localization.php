<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Supported locales
    |--------------------------------------------------------------------------
    */
    'supportedLocales' => [
        'it' => [
            'name' => 'Italian',
            'script' => 'Latn',
            'native' => 'italiano',
            'regional' => 'it_IT',
            'dir' => 'ltr',
        ],
        'en' => [
            'name' => 'English',
            'script' => 'Latn',
            'native' => 'english',
            'regional' => 'en_GB',
            'dir' => 'ltr',
        ],
        'ar' => [
            'name' => 'Arabic',
            'script' => 'Arab',
            'native' => 'العربية',
            'regional' => 'ar_SA',
            'dir' => 'rtl',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Hide default locale in URL
    |--------------------------------------------------------------------------
    |
    | When true, the default locale (config('app.locale')) is served
    | without a {locale} prefix — "/" and "/about-us" instead of "/it" and
    | "/it/about-us" — while every other locale keeps its prefix
    | ("/en/about-us", "/ar/about-us").
    |
    | When false (classic behavior), every locale — including the default
    | one — is served under its own "/{locale}/..." prefix, and "/" simply
    | redirects to the negotiated locale.
    |
    */
    'hideDefaultLocaleInURL' => true,

    /*
    |--------------------------------------------------------------------------
    | Use Accept-Language header
    |--------------------------------------------------------------------------
    |
    | Only relevant when hideDefaultLocaleInURL is false, since that is the
    | only case where "/" has to negotiate which locale to redirect a
    | first-time visitor to.
    |
    | When true, a visitor with no stored locale (session/cookie) is
    | redirected to the language their browser asks for, if supported.
    | When false, first-time visitors always land on the default locale.
    |
    */
    'useAcceptLanguageHeader' => false,

];
