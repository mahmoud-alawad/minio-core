<?php

namespace Minio\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Minio\Events\CmsEvent;
use Minio\Events\CmsEventInterface;
use Minio\Facades\Cms;
use Minio\Hooks\HookManager;
use Minio\Tests\TestCase;

class HooksTest extends TestCase
{
    protected function tearDown(): void
    {
        Cms::flush();

        parent::tearDown();
    }

    public function test_hook_manager_is_a_shared_singleton(): void
    {
        $this->assertSame(app(HookManager::class), app(HookManager::class));
    }

    public function test_cms_facade_registers_and_applies_filters(): void
    {
        Cms::filter('demo.title', fn (string $title) => strtoupper($title));

        $this->assertSame('HELLO', Cms::applyFilters('demo.title', 'hello'));
    }

    public function test_filters_registered_via_the_facade_are_visible_through_the_container(): void
    {
        Cms::filter('demo.shared', fn (int $n) => $n + 1);

        $this->assertSame(2, app(HookManager::class)->applyFilters('demo.shared', 1));
    }

    public function test_config_switch_disables_filters_at_runtime(): void
    {
        Cms::filter('demo.switch', fn (string $v) => $v.'!');

        $this->assertSame('a!', Cms::applyFilters('demo.switch', 'a'));

        config(['cms.hooks.enabled' => false]);

        $this->assertSame('a', Cms::applyFilters('demo.switch', 'a'));
        $this->assertTrue(Cms::hasFilter('demo.switch'), 'Registrations must survive the switch.');
    }

    public function test_hooks_are_enabled_by_default(): void
    {
        $this->assertTrue(config('cms.hooks.enabled'));
    }

    public function test_cms_events_can_be_dispatched_and_faked(): void
    {
        Event::fake([DemoCmsEvent::class]);

        DemoCmsEvent::dispatch('payload');

        Event::assertDispatched(DemoCmsEvent::class, fn (DemoCmsEvent $e) => $e->value === 'payload');
    }

    public function test_a_listener_on_the_marker_interface_receives_every_cms_event(): void
    {
        $seen = [];

        Event::listen(CmsEventInterface::class, function (CmsEventInterface $event) use (&$seen) {
            $seen[] = $event::class;
        });

        DemoCmsEvent::dispatch('x');

        $this->assertSame([DemoCmsEvent::class], $seen);
    }
}

class DemoCmsEvent extends CmsEvent
{
    public function __construct(public readonly string $value) {}
}
