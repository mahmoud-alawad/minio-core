<?php

namespace Minio\Services\Content;

use Minio\Enums\ContentMode;
use Minio\Models\Page;

class BlocksContent implements ContentStrategy
{
    public function mode(): ContentMode
    {
        return ContentMode::Blocks;
    }

    /**
     * @return array<int, array{type: ?string, data: array<string, mixed>}>
     */
    public function toApi(Page $page, string $locale): array
    {
        return $page->contentBlocks($locale);
    }
}
