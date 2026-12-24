<?php

namespace Minio\Tests\Unit;

use Minio\Enums\WebhookAction;
use Minio\Services\Webhooks\WebhookEvent;
use PHPUnit\Framework\TestCase;

class WebhookEventTest extends TestCase
{
    public function test_name_and_payload_omit_empty_values(): void
    {
        $event = new WebhookEvent('page', WebhookAction::Published, 7, 'Home', '/home');

        $this->assertSame('page.published', $event->name());
        $this->assertSame(['resource' => 'page', 'action' => 'published', 'id' => 7, 'label' => 'Home', 'path' => '/home'], $event->payload());
    }

    public function test_only_pages_offer_a_publish_event(): void
    {
        $options = WebhookEvent::options(['page', 'menu']);

        $this->assertArrayHasKey('page.published', $options);
        $this->assertArrayNotHasKey('menu.published', $options);
        $this->assertArrayHasKey('menu.deleted', $options);
    }
}
