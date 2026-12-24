<?php

namespace Minio\Events;

use Illuminate\Database\Eloquent\Model;

/**
 * Dispatched by the admin CRUD after a record was created or updated and
 * everything that belongs to it has been written: the record itself, its
 * relations and its custom fields. That makes it the right moment to react
 * to a save (reindex, clear a cache, notify another system); listening to
 * the Eloquent "saved" event instead would fire before relations and custom
 * fields are stored.
 *
 * Only saves made through the admin panel dispatch it — code that calls
 * `$model->save()` directly does not.
 */
class ResourceSaved extends CmsEvent
{
    /**
     * @param  string  $resource  Resource key, e.g. "page".
     * @param  Model  $model  The saved record, fresh from the write.
     * @param  bool  $wasCreated  True for a new record, false for an update.
     */
    public function __construct(
        public readonly string $resource,
        public readonly Model $model,
        public readonly bool $wasCreated,
    ) {}

    public function is(string $resource): bool
    {
        return $this->resource === $resource;
    }
}
