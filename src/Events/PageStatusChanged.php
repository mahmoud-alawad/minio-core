<?php

namespace Minio\Events;

use Minio\Models\Page;

/**
 * Dispatched after a page was saved with a different status, or created
 * (`$from` is then null). Carries only the model and plain strings, so
 * listeners can implement ShouldQueue.
 */
class PageStatusChanged extends CmsEvent
{
    public function __construct(
        public readonly Page $page,
        public readonly ?string $from,
        public readonly string $to,
    ) {}
}
