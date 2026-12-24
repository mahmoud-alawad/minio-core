<?php

namespace Minio\Services\Pages;

use Illuminate\Contracts\Auth\Authenticatable;
use Minio\Enums\PageStatus;

/**
 * Who may take a page live. Editors without "pages.publish" can only send a
 * page to review; a page that is already published keeps its status.
 */
class PagePublishingPolicy
{
    public function canPublish(?Authenticatable $user): bool
    {
        return $user !== null && method_exists($user, 'hasPermission') && $user->hasPermission('pages.publish');
    }

    public function resolveStatus(?Authenticatable $user, ?string $requested, ?string $current): ?string
    {
        if ($requested !== PageStatus::Published->value || $this->canPublish($user)) {
            return $requested;
        }

        return $current === PageStatus::Published->value
            ? PageStatus::Published->value
            : PageStatus::InReview->value;
    }
}
