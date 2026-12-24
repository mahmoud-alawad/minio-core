<?php

namespace Minio\Facades;

use Illuminate\Support\Facades\Facade;
use Minio\Themes\ThemeManager;

/**
 * @method static array<string, \Minio\Themes\Theme> all()
 * @method static \Minio\Themes\Theme|null find(string $name)
 * @method static bool has(string $name)
 * @method static \Minio\Themes\Theme|null active()
 * @method static \Minio\Themes\Theme activate(string $name)
 * @method static void deactivate()
 * @method static array<int, string> viteEntries()
 *
 * @see ThemeManager
 */
class Theme extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return ThemeManager::class;
    }
}
