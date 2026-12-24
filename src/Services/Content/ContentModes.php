<?php

namespace Minio\Services\Content;

use Minio\Enums\ContentMode;
use Minio\Models\Page;

/**
 * The content strategies known to the CMS, keyed by mode value.
 */
class ContentModes
{
    /** @var array<string, ContentStrategy> */
    private array $strategies = [];

    public function __construct()
    {
        foreach ([new BlocksContent, new BuilderContent] as $strategy) {
            $this->register($strategy);
        }
    }

    public function register(ContentStrategy $strategy): void
    {
        $this->strategies[$strategy->mode()->value] = $strategy;
    }

    public function for(Page $page): ContentStrategy
    {
        return $this->strategies[ContentMode::normalize($page->contentMode())->value];
    }

    /**
     * Every mode's key, with only the active one filled in.
     *
     * @return array<string, mixed>
     */
    public function toApi(Page $page, string $locale): array
    {
        $active = $this->for($page);
        $content = ['mode' => $active->mode()->value];

        foreach ($this->strategies as $value => $strategy) {
            $content[$value] = $strategy === $active ? $strategy->toApi($page, $locale) : null;
        }

        return $content;
    }
}
