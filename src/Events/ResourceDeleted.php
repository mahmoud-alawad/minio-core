<?php

namespace Minio\Events;

use Illuminate\Database\Eloquent\Model;

/**
 * Dispatched by the admin CRUD after a record was deleted (soft-deleted when
 * the model uses SoftDeletes), once per record — a bulk delete dispatches one
 * per deleted record. Records whose deletion was blocked by a
 * "{resource}.deleting" filter do not dispatch it.
 *
 * Only deletions made through the admin panel dispatch it.
 */
class ResourceDeleted extends CmsEvent
{
    /**
     * @param  string  $resource  Resource key, e.g. "page".
     * @param  Model  $model  The deleted record; its attributes are still readable.
     */
    public function __construct(
        public readonly string $resource,
        public readonly Model $model,
    ) {}

    public function is(string $resource): bool
    {
        return $this->resource === $resource;
    }
}
