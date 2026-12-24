<?php

namespace Minio\Support;

use Minio\Collections\CollectionRegistry;
use Minio\Http\Controllers\Admin\CollectionController;

/**
 * Turns the "collections" declared in config/admin.php into admin resources
 * (routes, navigation, SPA screens) without writing a controller or a model.
 */
class Collections
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(): array
    {
        return (array) config('admin.collections', []) + app(CollectionRegistry::class)->all();
    }

    public static function register(): void
    {
        foreach (self::definitions() as $key => $definition) {
            $uri = $definition['uri'] ?? $key;

            config(["admin.resources.collection_{$key}" => [
                'name' => $uri,
                'uri' => $uri,
                'controller' => CollectionController::class,
                'permission' => self::permissionBase($key, $definition),
                'label' => $definition['label'] ?? ucfirst($key),
                'icon' => $definition['icon'] ?? 'document',
                'collection' => $key,
            ]]);

            $items = (array) config('admin.navigation.content.items', []);
            $items[] = ['resource' => "collection_{$key}"];
            config(['admin.navigation.content.items' => $items]);
        }
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    public static function permissionBase(string $key, array $definition): string
    {
        return (string) ($definition['permission'] ?? str_replace('-', '_', $key));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function forUri(string $uri): ?array
    {
        foreach (self::definitions() as $key => $definition) {
            if (($definition['uri'] ?? $key) === $uri) {
                return ['key' => $key] + $definition;
            }
        }

        return null;
    }
}
