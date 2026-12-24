<?php

namespace Minio\Events;

use Minio\Models\Media;

/**
 * Dispatched after a media item was deleted from the library: its file is
 * gone from the disk and its record from the database (the model's
 * attributes, including `disk` and `path`, are still readable). Dispatched
 * once per item, bulk deletes included. Items a "media.deleting" filter
 * blocked do not dispatch it.
 *
 * Typical use: purge the file from a CDN.
 *
 * It is not dispatched when a form field's previous file is removed because
 * the field was replaced or cleared; those removals only delete the file.
 */
class MediaDeleted extends CmsEvent
{
    public function __construct(public readonly Media $media) {}
}
