<?php

namespace Minio\Enums;

/**
 * The values of pages.status. The column stays a plain string, so existing
 * data and code comparing against 'published' keep working.
 */
enum PageStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Private = 'private';
    case InReview = 'in_review';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $status) => $status->value, self::cases());
    }
}
