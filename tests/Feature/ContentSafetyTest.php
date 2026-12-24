<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Minio\Models\ActivityLog;
use Minio\Models\Page;
use Minio\Models\Role;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;

/**
 * Version history, drafts, scheduled unpublishing and the activity log.
 */
class ContentSafetyTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();

        $user->roles()->attach(Role::create(['name' => ['en' => 'Super Admin'], 'slug' => 'super-admin', 'is_system' => true]));

        return $user;
    }

    private function page(array $overrides = []): Page
    {
        return Page::create([
            'title' => ['en' => 'First'],
            'slug' => ['en' => 'first'],
            'status' => 'draft',
            'robots' => 'index,follow',
            ...$overrides,
        ]);
    }

    public function test_every_change_creates_a_version_and_can_be_restored(): void
    {
        $page = $this->page();

        $page->update(['title' => ['en' => 'Second']]);
        $page->update(['title' => ['en' => 'Second']]);

        $this->assertSame(2, $page->revisions()->count(), 'identical saves do not add versions');

        $first = $page->revisions()->reorder('id')->first();
        $admin = $this->admin();

        $this->actingAs($admin)->getJson(route('admin.pages.revisions', $page))
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($admin)->postJson(route('admin.pages.revisions.restore', [$page, $first]))->assertOk();

        $this->assertSame('First', $page->fresh()->getTranslation('title', 'en'));
        $this->assertSame(3, $page->revisions()->count());
        $this->assertSame(1, ActivityLog::where('action', 'restored')->count());
    }

    public function test_old_versions_are_pruned(): void
    {
        config(['cms.revisions.keep' => 3]);

        $page = $this->page();

        foreach (range(1, 6) as $number) {
            $page->update(['title' => ['en' => "Title {$number}"]]);
        }

        $this->assertSame(3, $page->revisions()->count());
    }

    public function test_a_draft_is_stored_beside_the_live_page_and_cleared_on_save(): void
    {
        $page = $this->page(['status' => 'published']);
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson(route('admin.pages.draft.save', $page), ['values' => ['title' => ['en' => 'Work in progress']]])
            ->assertOk();

        $this->assertSame('First', $page->fresh()->getTranslation('title', 'en'), 'live page untouched');

        $this->actingAs($admin)->getJson(route('admin.pages.edit', $page))
            ->assertJsonPath('draft.values.title.en', 'Work in progress');

        $this->actingAs($admin)->get(route('admin.pages.preview', $page).'?locale=en&draft=1')
            ->assertSee('Work in progress');

        $this->actingAs($admin)->deleteJson(route('admin.pages.draft.discard', $page))->assertOk();

        $this->assertNull($page->fresh()->draft);
    }

    public function test_a_page_disappears_after_its_unpublish_date(): void
    {
        $live = $this->page(['status' => 'published', 'published_at' => now()->subDay(), 'unpublish_at' => now()->addDay()]);
        $expired = $this->page(['slug' => ['en' => 'expired'], 'status' => 'published', 'published_at' => now()->subDays(2), 'unpublish_at' => now()->subMinute()]);

        $ids = Page::published()->pluck('id');

        $this->assertTrue($ids->contains($live->id));
        $this->assertFalse($ids->contains($expired->id));
        $this->assertFalse($expired->isLive());
    }

    public function test_the_activity_log_is_read_only_and_records_admin_changes(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson(route('admin.pages.store'), [
            'title' => ['en' => 'Logged'],
            'slug' => ['en' => 'logged'],
            'status' => 'draft',
            'robots' => 'index,follow',
        ])->assertSuccessful();

        $response = $this->actingAs($admin)->getJson(route('admin.activity.index'))->assertOk();

        $response->assertJsonPath('abilities.create', false)
            ->assertJsonPath('abilities.delete', false);

        $this->assertSame('created', ActivityLog::first()->action);
        $this->assertSame('Logged', ActivityLog::first()->subject_label);

        $this->actingAs($admin)->postJson('/admin/activity', [])->assertStatus(405);
    }
}
