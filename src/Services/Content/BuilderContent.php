<?php

namespace Minio\Services\Content;

use Minio\Enums\ContentMode;
use Minio\Models\Page;

class BuilderContent implements ContentStrategy
{
    public function mode(): ContentMode
    {
        return ContentMode::Builder;
    }

    /**
     * @return array{html: string, css: string}
     */
    public function toApi(Page $page, string $locale): array
    {
        return $page->builderContent($locale);
    }
}
