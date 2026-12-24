<?php

namespace Minio\Enums;

enum WebhookAction: string
{
    case Created = 'created';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case Published = 'published';

    /**
     * Actions that exist for a resource. Only pages have a publish step.
     *
     * @return array<int, self>
     */
    public static function forResource(string $resource): array
    {
        return $resource === 'page'
            ? self::cases()
            : [self::Created, self::Updated, self::Deleted];
    }
}
