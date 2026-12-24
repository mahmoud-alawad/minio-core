<?php

namespace Minio\Services\Content;

use Minio\Enums\ContentMode;
use Minio\Models\Page;

/**
 * One way of authoring and exposing a page body. Implement this and register
 * it in ContentModes to add a mode without touching the model or the API.
 */
interface ContentStrategy
{
    public function mode(): ContentMode;

    /**
     * The mode's content for one locale, as the content API returns it.
     */
    public function toApi(Page $page, string $locale): mixed;
}
