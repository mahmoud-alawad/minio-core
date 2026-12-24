<?php

namespace Minio\Facades;

use Illuminate\Support\Facades\Facade;
use Minio\CmsManager;

/**
 * Entry point for extending the CMS from a host application or another
 * package. See docs/EXTENDING.md for the catalogue of hooks and events.
 *
 * @method static \Minio\CmsManager collection(\Minio\Collections\Collection|string $collection)
 * @method static \Minio\CmsManager plugin(\Minio\Plugins\Plugin|string $plugin)
 * @method static \Minio\CmsManager addFields(string $resource, array $fields)
 * @method static \Minio\Hooks\HookManager filter(string $hook, callable|string $callback, int $priority = 10)
 * @method static mixed applyFilters(string $hook, mixed $value, mixed ...$context)
 * @method static bool hasFilter(string $hook)
 * @method static bool removeFilter(string $hook, callable|string|null $callback = null, ?int $priority = null)
 * @method static void flush(?string $hook = null)
 *
 * @see CmsManager
 */
class Cms extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CmsManager::class;
    }
}
