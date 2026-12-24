<?php

namespace Minio\Services\Search;

/**
 * One match in the admin palette.
 */
final readonly class SearchResult
{
    public function __construct(public string $label, public string $hint, public string $url) {}

    /**
     * @return array{label: string, hint: string, url: string}
     */
    public function toArray(): array
    {
        return ['label' => $this->label, 'hint' => $this->hint, 'url' => $this->url];
    }
}
