<?php

namespace Minio\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static array<int, string> getSupportedLocales()
 * @method static string getDefaultLocale()
 * @method static string getCurrentLocale()
 * @method static bool isSupported(?string $locale)
 * @method static bool isDefaultLocale(?string $locale = null)
 * @method static array<string, string> meta(string $locale)
 * @method static string label(string $locale)
 * @method static bool isRtl(?string $locale = null)
 * @method static string direction(?string $locale = null)
 * @method static string bcp47(?string $locale = null)
 * @method static bool hidesDefaultLocaleInURL()
 * @method static bool usesAcceptLanguageHeader()
 * @method static void setLocale(string $locale)
 * @method static string negotiate(\Illuminate\Http\Request $request)
 * @method static string getLocalizedURL(string $locale, ?\Illuminate\Database\Eloquent\Model $translatable = null, string $slugAttribute = 'slug')
 * @method static array<string, string> alternates(?\Illuminate\Database\Eloquent\Model $translatable = null, string $slugAttribute = 'slug')
 *
 * @see \Minio\Services\LocalizationManager
 */
class Localization extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Minio\Services\LocalizationManager::class;
    }
}
