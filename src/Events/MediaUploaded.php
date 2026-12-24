<?php

namespace Minio\Events;

use Minio\Models\Media;

/**
 * Dispatched after an uploaded file was stored and its media record created.
 * The right moment for follow-up work: generate thumbnails, push the file to
 * a CDN, notify another system. It carries only the Media model, so listeners
 * can implement ShouldQueue.
 *
 * Dispatched for every upload that goes through the CMS, whether from the
 * media library or from an image/file field of a form. Files attached by
 * picking an existing item from the library are not uploads and do not
 * dispatch it.
 */
class MediaUploaded extends CmsEvent
{
    public function __construct(public readonly Media $media) {}
}
