<?php

namespace Minio\Events;

use Minio\Models\Page;

/**
 * Dispatched once when a page goes live: its status is "published" and its
 * publication date has been reached. That is either at the save that
 * published it, or, for a page scheduled in the future, when the
 * `minio:publish-scheduled` command (run every minute by the scheduler) sees
 * the date has passed. It is dispatched again only after the page was
 * unpublished in between.
 *
 * Typical use: clear a cache, ping a search engine, post to social media.
 */
class PagePublished extends CmsEvent
{
    public function __construct(public readonly Page $page) {}
}
