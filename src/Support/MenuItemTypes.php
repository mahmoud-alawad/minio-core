<?php

namespace Minio\Support;

use Minio\Enums\PageStatus;
use Minio\Facades\Cms;
use Minio\Facades\Localization;
use Minio\Models\Page;
use UnexpectedValueException;

/**
 * Registry of the model types a menu item can link to (besides a plain
 * "url" item, which the builder handles separately since it has no
 * backing model).
 *
 * To make a new model linkable from the menu builder (e.g. a future
 * Product), add an entry here — nothing else in the builder (view, JS,
 * validation) is hardcoded to "page" and needs touching.
 *
 *   'product' => [
 *       'label' => 'menus.builder.types.product',
 *       'items' => fn (string $locale) => Product::query()->get()->map(...)->all(),
 *       'resolveUrl' => fn (int $itemId, string $locale) => optional(
 *           Product::find($itemId)
 *       )->url($locale),
 *   ],
 */
class MenuItemTypes
{
    /**
     * Types added at runtime with register().
     *
     * @var array<string, array>
     */
    private static array $registered = [];

    /**
     * Makes a model linkable from the menu builder. Call it from a service
     * provider's boot(); the definition has the keys shown above. The
     * "menus.item_types" filter can also add, change or remove types.
     */
    public static function register(string $type, array $definition): void
    {
        self::$registered[$type] = $definition;
    }

    public static function unregister(string $type): void
    {
        unset(self::$registered[$type]);
    }

    /**
     * @return array<string, array{
     *     label: string,
     *     items: callable(string): array<int, array{id: int, title: string, url: ?string}>,
     *     resolveUrl: callable(int, string): ?string,
     * }>
     */
    public static function definitions(): array
    {
        $definitions = array_merge(self::builtIn(), self::$registered);

        $definitions = Cms::applyFilters('menus.item_types', $definitions);

        if (! is_array($definitions)) {
            throw new UnexpectedValueException('The [menus.item_types] filter must return an array of type definitions.');
        }

        return $definitions;
    }

    /**
     * @return array<string, array>
     */
    private static function builtIn(): array
    {
        return [
            'page' => [
                'label' => 'menus.builder.types.page',

                'items' => function (string $locale): array {
                    return Page::query()
                        ->latest('id')
                        ->get()
                        ->map(fn (Page $page) => [
                            'id' => $page->id,
                            'title' => $page->getTranslation('title', $locale)
                                ?? $page->getTranslation('title', config('app.fallback_locale'))
                                ?? "#{$page->id}",
                            'url' => Localization::getLocalizedURL($locale, $page),
                            'published' => $page->status === PageStatus::Published->value,
                        ])
                        ->values()
                        ->all();
                },

                'resolveUrl' => function (int $itemId, string $locale): ?string {
                    $page = Page::find($itemId);

                    return $page ? Localization::getLocalizedURL($locale, $page) : null;
                },
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function keys(): array
    {
        return array_keys(self::definitions());
    }

    /**
     * @return ?array{label: string, items: callable, resolveUrl: callable}
     */
    public static function get(string $type): ?array
    {
        return self::definitions()[$type] ?? null;
    }

    public static function exists(string $type): bool
    {
        return isset(self::definitions()[$type]);
    }
}
