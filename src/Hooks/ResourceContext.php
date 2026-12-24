<?php

namespace Minio\Hooks;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Read-only description of the admin CRUD operation a filter is running in,
 * passed as context to the filters applied by AdminController.
 *
 *   Cms::filter('page.saving', function (array $data, ResourceContext $context) {
 *       if ($context->isCreating()) {
 *           $data['robots'] ??= 'noindex,follow';
 *       }
 *
 *       return $data;
 *   });
 */
final class ResourceContext
{
    /**
     * @param  string  $resource  Resource key, e.g. "page" (the prefix of its hooks).
     * @param  class-string<Model>  $model  The resource's Eloquent class.
     * @param  ?Model  $item  The persisted record being updated or deleted; null
     *                        while creating or when no record is involved (index,
     *                        create form).
     */
    public function __construct(
        public readonly string $resource,
        public readonly string $model,
        public readonly Request $request,
        public readonly string $locale,
        public readonly ?Model $item = null,
    ) {}

    /**
     * True when no existing record is involved.
     */
    public function isCreating(): bool
    {
        return $this->item === null;
    }

    public function is(string $resource): bool
    {
        return $this->resource === $resource;
    }
}
