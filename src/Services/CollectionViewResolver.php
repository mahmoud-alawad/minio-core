<?php

namespace Minio\\Services;

use Illuminate\\Contracts\\View\\Factory as ViewFactory;
use Minio\\Facades\\Cms;
use UnexpectedValueException;

/**
 * Resolves the Blade template for a public collection action.
 *
 * Themes can override a collection template by providing
 * collections.{collection}.{action}. The legacy fallback is kept so
 * existing themes continue to render while they migrate.
 */
class CollectionViewResolver
{
    public function __construct(private readonly ViewFactory $views) {}

    /**
     * @param  non-empty-string  $collection
     * @param  non-empty-string  $action
     */
    public function resolve(string $collection, string $action, string $fallback): string
    {
        if (! preg_match('/^[A-Za-z0-9_-]+$/', $collection)) {
            throw new UnexpectedValueException('The collection view key contains invalid characters.');
        }

        if (! preg_match('/^[A-Za-z0-9_-]+$/', $action)) {
            throw new UnexpectedValueException('The collection view action contains invalid characters.');
        }

        $view = "collections.{$collection}.{$action}";

        if (! $this->views->exists($view)) {
            $view = $fallback;
        }

        $view = Cms::applyFilters(
            "site.collection.{$collection}.{$action}.view",
            $view,
            $fallback,
        );

        $view = Cms::applyFilters(
            'site.collection.view',
            $view,
            $collection,
            $action,
            $fallback,
        );

        if (! is_string($view) || $view === '') {
            throw new UnexpectedValueException(
                "The [site.collection.view] filters must return a non-empty view name for [{$collection}.{$action}]."
            );
        }

        return $view;
    }
}
