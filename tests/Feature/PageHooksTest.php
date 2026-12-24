<?php

namespace Minio\Tests\Feature;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Minio\Events\PagePublished;
use Minio\Events\PageStatusChanged;
use Minio\Events\PageUnpublished;
use Minio\Facades\Cms;
use Minio\Models\Page;
use Minio\Tests\TestCase;

class PageHooksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    private function page(array $attrs = []): Page
    {
        return Page::create(array_merge([
            'title' => ['en' => 'About'],
            'slug' => ['en' => 'about'],
            'status' => 'draft',
            'robots' => 'index,follow',
            'content' => ['mode' => 'rich_text', 'rich_text' => ['en' => '<p>Hi</p>']],
        ], $attrs));
    }

    // ---- scopes ------------------------------------------------------------

    public function test_scopes(): void
    {
        $live = $this->page(['status' => 'published', 'slug' => ['en' => 'a']]);
        $private = $this->page(['status' => 'private', 'slug' => ['en' => 'b']]);
        $this->page(['status' => 'draft', 'slug' => ['en' => 'c']]);
        $this->page(['status' => 'published', 'published_at' => now()->addDay(), 'slug' => ['en' => 'd']]);

        $this->assertSame([$live->id], Page::published()->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$live->id, $private->id], Page::viewable()->pluck('id')->all());
        $this->assertTrue($live->isLive());
    }

    // ---- events ------------------------------------------------------------

    public function test_creating_a_published_page_dispatches_status_and_published(): void
    {
        Event::fake([PageStatusChanged::class, PagePublished::class, PageUnpublished::class]);

        $page = $this->page(['status' => 'published']);

        Event::assertDispatched(PageStatusChanged::class, fn ($e) => $e->from === null && $e->to === 'published' && $e->page->is($page));
        Event::assertDispatched(PagePublished::class, 1);
        Event::assertNotDispatched(PageUnpublished::class);
        $this->assertNotNull($page->fresh()->published_announced_at);
    }

    public function test_creating_a_draft_dispatches_only_status_changed(): void
    {
        Event::fake([PageStatusChanged::class, PagePublished::class]);

        $this->page();

        Event::assertDispatched(PageStatusChanged::class, fn ($e) => $e->to === 'draft');
        Event::assertNotDispatched(PagePublished::class);
    }

    public function test_publish_then_unpublish_then_republish(): void
    {
        $page = $this->page();
        Event::fake([PageStatusChanged::class, PagePublished::class, PageUnpublished::class]);

        $page->update(['status' => 'published']);
        Event::assertDispatched(PagePublished::class, 1);
        Event::assertDispatched(PageStatusChanged::class, fn ($e) => $e->from === 'draft' && $e->to === 'published');

        $page->update(['title' => ['en' => 'Renamed']]);
        Event::assertDispatched(PagePublished::class, 1);
        Event::assertDispatchedTimes(PageStatusChanged::class, 1);

        $page->update(['status' => 'private']);
        Event::assertDispatched(PageUnpublished::class, 1);
        $this->assertNull($page->fresh()->published_announced_at);

        $page->update(['status' => 'published']);
        Event::assertDispatched(PagePublished::class, 2);
    }

    public function test_scheduled_page_is_announced_by_the_command(): void
    {
        Event::fake([PagePublished::class]);
        $page = $this->page(['status' => 'published', 'published_at' => now()->addHour()]);

        Event::assertNotDispatched(PagePublished::class);

        $this->travel(2)->hours();
        Artisan::call('minio:publish-scheduled');
        Event::assertDispatched(PagePublished::class, fn ($e) => $e->page->is($page));

        Artisan::call('minio:publish-scheduled');
        Event::assertDispatched(PagePublished::class, 1);
    }

    public function test_command_is_scheduled_every_minute(): void
    {
        $events = collect(app(Schedule::class)->events());

        $this->assertTrue($events->contains(fn ($e) => str_contains($e->command, 'minio:publish-scheduled') && $e->expression === '* * * * *'));
    }

    // ---- site filters ------------------------------------------------------

    public function test_site_page_renders_and_unknown_is_404(): void
    {
        $this->page(['status' => 'published']);

        $this->get('/about')->assertOk();
        $this->get('/nope')->assertNotFound();
    }

    public function test_pages_query_filter_can_narrow_the_site(): void
    {
        $this->page(['status' => 'published']);
        Cms::filter('site.pages.query', fn ($q, $purpose) => $q->where('robots', 'noindex,nofollow'));

        $this->get('/about')->assertNotFound();
    }

    public function test_page_filter_can_swap_or_hide_the_page(): void
    {
        $this->page(['status' => 'published']);
        Cms::filter('site.page', fn ($page) => null);

        $this->get('/about')->assertNotFound();
    }

    public function test_page_filter_must_return_a_page_or_null(): void
    {
        $this->page(['status' => 'published']);
        Cms::filter('site.page', fn () => 'x');
        $this->withoutExceptionHandling();

        $this->expectException(\UnexpectedValueException::class);
        $this->get('/about');
    }

    public function test_view_and_data_filters(): void
    {
        $this->page(['status' => 'published']);
        Cms::filter('site.page.data', fn (array $d) => [...$d, 'extra' => 'EXTRA-123']);
        $this->app['view']->addNamespace('t', sys_get_temp_dir());
        file_put_contents(sys_get_temp_dir().'/pg.blade.php', '{{ $page->title }}|{{ $extra }}');
        Cms::filter('site.page.view', fn () => 't::pg');

        $this->get('/about')->assertOk()->assertSee('About|EXTRA-123', false);
    }

    public function test_home_lists_only_live_pages_and_filter_applies(): void
    {
        $this->page(['status' => 'published', 'title' => ['en' => 'LiveOne'], 'slug' => ['en' => 'one']]);
        $this->page(['status' => 'draft', 'title' => ['en' => 'DraftOne'], 'slug' => ['en' => 'two']]);

        $this->get('/')->assertSee('LiveOne')->assertDontSee('DraftOne');

        Cms::filter('site.pages.query', fn ($q, $purpose) => $purpose === 'home' ? $q->whereRaw('1 = 0') : $q);
        $this->get('/')->assertDontSee('LiveOne');
    }
}
