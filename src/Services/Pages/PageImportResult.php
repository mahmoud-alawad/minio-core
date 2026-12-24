<?php

namespace Minio\Services\Pages;

final readonly class PageImportResult
{
    public function __construct(public int $created = 0, public int $skipped = 0) {}

    /**
     * @return array{created: int, skipped: int}
     */
    public function toArray(): array
    {
        return ['created' => $this->created, 'skipped' => $this->skipped];
    }
}
