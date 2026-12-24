<?php

namespace Minio\Tests\Unit;

use Illuminate\Foundation\Auth\User;
use Minio\Services\Pages\PagePublishingPolicy;
use PHPUnit\Framework\TestCase;

class PagePublishingPolicyTest extends TestCase
{
    private function user(bool $canPublish): User
    {
        return new class($canPublish) extends User
        {
            public function __construct(private bool $allowed) {}

            public function hasPermission(string $permission): bool
            {
                return $this->allowed && $permission === 'pages.publish';
            }
        };
    }

    public function test_publishers_get_the_status_they_ask_for(): void
    {
        $this->assertSame('published', (new PagePublishingPolicy)->resolveStatus($this->user(true), 'published', 'draft'));
    }

    public function test_editors_are_sent_to_review_unless_already_published(): void
    {
        $policy = new PagePublishingPolicy;

        $this->assertSame('in_review', $policy->resolveStatus($this->user(false), 'published', 'draft'));
        $this->assertSame('in_review', $policy->resolveStatus($this->user(false), 'published', null));
        $this->assertSame('published', $policy->resolveStatus($this->user(false), 'published', 'published'));
    }

    public function test_other_statuses_pass_through_and_guests_cannot_publish(): void
    {
        $policy = new PagePublishingPolicy;

        $this->assertSame('draft', $policy->resolveStatus($this->user(false), 'draft', 'published'));
        $this->assertFalse($policy->canPublish(null));
    }
}
