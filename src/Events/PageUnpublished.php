<?php

namespace Minio\Events;

use Minio\Models\Page;

/**
 * Dispatched after a page that was "published" was saved with another status
 * (draft or private).
 */
class PageUnpublished extends CmsEvent
{
    public function __construct(public readonly Page $page) {}
}
