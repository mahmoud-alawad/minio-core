<?php

namespace Minio\Services\Search;

/**
 * The matches of one resource (pages, media, ...).
 */
final readonly class SearchGroup
{
    /**
     * @param  array<int, SearchResult>  $items
     */
    public function __construct(public string $key, public array $items) {}

    /**
     * @return array{key: string, items: array<int, array{label: string, hint: string, url: string}>}
     */
    public function toArray(): array
    {
        return ['key' => $this->key, 'items' => array_map(fn (SearchResult $item) => $item->toArray(), $this->items)];
    }
}
