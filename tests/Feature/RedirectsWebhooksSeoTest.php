<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Minio\Enums\WebhookAction;
use Minio\Jobs\DeliverWebhook;
use Minio\Models\Page;
use Minio\Models\Redirect;
use Minio\Models\Role;
use Minio\Models\Webhook;
use Minio\Services\Webhooks\WebhookEvent;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;

class RedirectsWebhooksSeoTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::create(['name' => ['en' => 'Super Admin'], 'slug' => 'super-admin', 'is_system' => true]));

        return $this->actingAs($user)->app['auth']->user();
    }

    private function page(string $slug, ?int $parent = null): Page
    {
        return Page::create(['title' => ['en' => ucfirst($slug)], 'slug' => ['en' => $slug], 'status' => 'published', 'parent_id' => $parent]);
    }

    public function test_changing_a_slug_leaves_a_redirect_for_the_page_and_its_children(): void
    {
        $parent = $this->page('about');
        $this->page('team', $parent->id);

        $parent->update(['slug' => ['en' => 'company']]);

        $this->assertDatabaseHas('redirects', ['to_path' => '/company', 'is_automatic' => true]);
        $this->assertDatabaseHas('redirects', ['to_path' => '/company/team']);
        $this->assertSame(2, Redirect::count());
    }

    public function test_redirect_chains_collapse(): void
    {
        Redirect::remember('/a', '/b');
        Redirect::remember('/b', '/c');

        $this->assertSame('/c', Redirect::where('from_path', '/a')->value('to_path'));
    }

    public function test_public_request_to_an_old_path_is_redirected_and_counted(): void
    {
        Redirect::create(['from_path' => '/old', 'to_path' => '/new', 'status_code' => 301]);

        $this->get('/old')->assertStatus(301)->assertRedirect(url('/new'));
        $this->assertSame(1, Redirect::first()->hits);
    }

    public function test_sitemap_lists_published_indexable_pages_only(): void
    {
        $this->page('live');
        Page::create(['title' => ['en' => 'Hidden'], 'slug' => ['en' => 'hidden'], 'status' => 'published', 'robots' => 'noindex,nofollow']);
        Page::create(['title' => ['en' => 'Draft'], 'slug' => ['en' => 'draft'], 'status' => 'draft']);

        $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

        $this->assertStringContainsString('/live', $xml);
        $this->assertStringNotContainsString('/hidden', $xml);
        $this->assertStringNotContainsString('/draft', $xml);
    }

    public function test_published_page_has_open_graph_tags(): void
    {
        $this->page('live');

        $this->get('/live')->assertOk()->assertSee('property="og:title"', false);
    }

    public function test_webhooks_are_dispatched_for_matching_events_only(): void
    {
        Queue::fake();
        $this->admin();

        Webhook::create(['name' => 'all', 'url' => 'https://example.com/a', 'events' => []]);
        Webhook::create(['name' => 'menus', 'url' => 'https://example.com/b', 'events' => ['menu.created']]);

        $this->postJson(route('admin.pages.store'), ['title' => ['en' => 'Hello'], 'slug' => ['en' => 'hello'], 'status' => 'draft', 'robots' => 'index,follow'])->assertSuccessful();

        Queue::assertPushed(DeliverWebhook::class, 1);
        Queue::assertPushed(DeliverWebhook::class, fn (DeliverWebhook $job) => $job->event->name() === 'page.created');
    }

    public function test_delivery_is_signed_and_private_targets_are_refused(): void
    {
        Http::fake();
        $hook = Webhook::create(['name' => 'x', 'url' => 'https://93.184.216.34/hook', 'secret' => 's3cret']);

        (new DeliverWebhook($hook, new WebhookEvent('page', WebhookAction::Created, 1)))->handle();

        Http::assertSent(function ($request) {
            return $request->hasHeader('X-Minio-Signature')
                && $request->header('X-Minio-Signature')[0] === 'sha256='.hash_hmac('sha256', $request->body(), 's3cret');
        });

        $this->assertFalse(DeliverWebhook::isSafeTarget('http://127.0.0.1/x'));
        $this->assertFalse(DeliverWebhook::isSafeTarget('http://10.0.0.5/x'));
        $this->assertFalse(DeliverWebhook::isSafeTarget('ftp://93.184.216.34/x'));
    }

    public function test_pages_export_and_import_round_trip(): void
    {
        $this->admin();
        $parent = $this->page('about');
        $this->page('team', $parent->id);

        $json = $this->get(route('admin.pages.export'))->assertOk()->getContent();
        Page::withTrashed()->forceDelete();

        $file = UploadedFile::fake()->createWithContent('pages.json', $json);
        $this->postJson(route('admin.pages.import'), ['file' => $file])->assertJson(['created' => 2, 'skipped' => 0]);

        $team = Page::all()->first(fn (Page $p) => $p->getTranslation('slug', 'en') === 'team');
        $this->assertSame('about/team', $team->fullPath('en'));
        $this->assertSame('draft', $team->status);

        $this->postJson(route('admin.pages.import'), ['file' => UploadedFile::fake()->createWithContent('pages.json', $json)])
            ->assertJson(['created' => 0, 'skipped' => 2]);
    }

    public function test_pages_can_be_imported_from_csv(): void
    {
        $this->admin();

        $csv = "title;slug;parent_path;meta_title;content\nAbout;about;;About us;<p>Hello</p>\nTeam;team;about;;\n";

        $this->postJson(route('admin.pages.import'), ['file' => UploadedFile::fake()->createWithContent('pages.csv', $csv)])
            ->assertJson(['created' => 2, 'skipped' => 0]);

        $team = Page::all()->first(fn (Page $p) => $p->getTranslation('slug', 'en') === 'team');
        $this->assertSame('about/team', $team->fullPath('en'));
        $this->assertSame('draft', $team->status);

        $this->postJson(route('admin.pages.import'), ['file' => UploadedFile::fake()->createWithContent('bad.csv', "foo,bar\n1,2\n")])->assertStatus(422);
    }
}
