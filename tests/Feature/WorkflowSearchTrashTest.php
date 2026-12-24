<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Minio\Facades\Cms;
use Minio\Models\Page;
use Minio\Models\Permission;
use Minio\Models\Role;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;

class WorkflowSearchTrashTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::create(['name' => ['en' => 'Super Admin'], 'slug' => 'super-admin', 'is_system' => true]));

        return $this->actingAs($user)->app['auth']->user();
    }

    private function editor(): User
    {
        $role = Role::create(['name' => ['en' => 'Writer'], 'slug' => 'writer']);
        $ids = collect(['admin.access', 'pages.view', 'pages.create', 'pages.update'])->map(fn (string $slug) => Permission::firstOrCreate(
            ['slug' => $slug],
            ['name' => ['en' => $slug], 'group' => ['en' => 'Test'], 'description' => ['en' => $slug], 'is_system' => true],
        )->id);
        $role->permissions()->attach($ids);
        $user = User::factory()->create();
        $user->roles()->attach($role);

        return $this->actingAs($user)->app['auth']->user();
    }

    private function payload(string $status): array
    {
        return ['title' => ['en' => 'Hello'], 'slug' => ['en' => 'hello'], 'status' => $status, 'robots' => 'index,follow'];
    }

    public function test_editor_without_publish_permission_sends_the_page_to_review(): void
    {
        $this->editor();

        $this->postJson(route('admin.pages.store'), $this->payload('published'))->assertSuccessful();

        $this->assertSame('in_review', Page::firstOrFail()->status);
        $this->assertNull(Page::firstOrFail()->published_at);
    }

    public function test_user_with_publish_permission_can_publish(): void
    {
        $this->superAdmin();

        $this->postJson(route('admin.pages.store'), $this->payload('published'))->assertSuccessful();

        $this->assertSame('published', Page::firstOrFail()->status);
    }

    public function test_in_review_pages_are_not_public(): void
    {
        Page::create(['title' => ['en' => 'Wip'], 'slug' => ['en' => 'wip'], 'status' => 'in_review']);

        $this->get('/wip')->assertNotFound();
    }

    public function test_trashed_pages_can_be_restored_or_removed(): void
    {
        $this->superAdmin();
        $page = Page::create(['title' => ['en' => 'Old'], 'slug' => ['en' => 'old'], 'status' => 'draft']);
        $page->delete();

        $this->getJson(route('admin.pages.trash'))->assertOk()->assertJsonPath('data.0.title', 'Old');
        $this->postJson(route('admin.pages.trash.restore', $page->id))->assertOk();
        $this->assertNull(Page::findOrFail($page->id)->deleted_at);

        $page->delete();
        $this->deleteJson(route('admin.pages.trash.force', $page->id))->assertOk();
        $this->assertSame(0, Page::withTrashed()->count());
    }

    public function test_global_search_finds_pages_and_respects_permissions(): void
    {
        Page::create(['title' => ['en' => 'Pricing plans'], 'slug' => ['en' => 'pricing'], 'status' => 'published']);

        $this->superAdmin();
        $this->getJson(route('admin.search', ['q' => 'pric']))
            ->assertOk()
            ->assertJsonPath('groups.0.key', 'pages')
            ->assertJsonPath('groups.0.items.0.label', 'Pricing plans');

        $this->getJson(route('admin.search', ['q' => 'p']))->assertJson(['groups' => []]);

        $this->editor();
        $this->getJson(route('admin.search', ['q' => 'pric']))->assertJsonCount(1, 'groups');
    }

    public function test_duplicating_a_page_copies_its_children_as_drafts(): void
    {
        $this->superAdmin();
        $parent = Page::create(['title' => ['en' => 'About'], 'slug' => ['en' => 'about'], 'status' => 'published']);
        Page::create(['title' => ['en' => 'Team'], 'slug' => ['en' => 'team'], 'status' => 'published', 'parent_id' => $parent->id]);

        $id = $this->postJson(route('admin.pages.duplicate', $parent->id), ['with_children' => true])->assertCreated()->json('id');

        $this->assertSame(4, Page::count());
        $child = Page::where('parent_id', $id)->firstOrFail();
        $this->assertSame('draft', $child->status);
        $this->assertSame('Team', $child->getTranslation('title', 'en'));
        $this->assertSame('team-copy', $child->getTranslation('slug', 'en'));

        $this->postJson(route('admin.pages.duplicate', $parent->id))->assertCreated();
        $this->assertSame(5, Page::count());
    }

    public function test_fields_can_be_restricted_to_a_permission(): void
    {
        Cms::filter('page.fields', function (array $fields) {
            $fields['internal_note'] = ['type' => 'text', 'label' => 'Note', 'permission' => 'pages.publish', 'rules' => ['nullable']];

            return $fields;
        });

        $this->editor();
        $names = collect($this->getJson(route('admin.pages.create'))->assertOk()->json('fields'))->pluck('name');
        $this->assertFalse($names->contains('internal_note'));

        $this->superAdmin();
        $names = collect($this->getJson(route('admin.pages.create'))->assertOk()->json('fields'))->pluck('name');
        $this->assertTrue($names->contains('internal_note'));
    }

    public function test_only_own_permission_limits_pages_to_the_creator(): void
    {
        $author = $this->editor();
        $role = $author->roles()->first();
        $role->permissions()->attach(Permission::firstOrCreate(
            ['slug' => 'pages.only_own'],
            ['name' => ['en' => 'Only own'], 'group' => ['en' => 'Pages'], 'description' => ['en' => 'x'], 'is_system' => true],
        )->id);

        $mine = $this->postJson(route('admin.pages.store'), $this->payload('draft'))->assertSuccessful()->json('id');
        $theirs = Page::create(['title' => ['en' => 'Theirs'], 'slug' => ['en' => 'theirs'], 'status' => 'draft', 'created_by' => 999]);

        $this->assertSame($author->id, Page::find($mine)->created_by);
        $this->getJson(route('admin.pages.index'))->assertJsonCount(1, 'rows');
        $this->getJson(route('admin.pages.edit', $theirs->id))->assertNotFound();
        $this->getJson(route('admin.pages.edit', $mine))->assertOk();

        $this->superAdmin();
        $this->getJson(route('admin.pages.index'))->assertJsonCount(2, 'rows');
    }
}
