<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Minio\Models\Form;
use Minio\Models\Menu;
use Minio\Models\Page;
use Minio\Models\Role;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;

/**
 * The JSON mode of the admin endpoints used by the React admin.
 */
class AdminSpaApiTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();

        $user->roles()->attach(Role::create([
            'name' => ['en' => 'Super Admin'],
            'slug' => 'super-admin',
            'is_system' => true,
        ]));

        return $user;
    }

    public function test_shell_embeds_bootstrap_data(): void
    {
        $this->withoutVite();

        $html = $this->actingAs($this->admin())
            ->get('/admin/roles')
            ->assertOk()
            ->assertSee('id="minio-admin-root"', false)
            ->getContent();

        $this->assertStringContainsString('id="minio-admin-bootstrap"', $html);
        $this->assertStringContainsString('"navigation"', $html);
    }

    public function test_shell_requires_authentication(): void
    {
        $this->get('/admin')->assertRedirect();
    }

    public function test_dashboard_json(): void
    {
        $this->actingAs($this->admin())
            ->getJson('/admin')
            ->assertOk()
            ->assertJsonStructure(['range', 'stats', 'labels', 'visits', 'totalViews', 'topPages']);
    }

    public function test_list_returns_columns_rows_and_meta(): void
    {
        $this->actingAs($this->admin())
            ->getJson(route('admin.roles.index'))
            ->assertOk()
            ->assertJsonStructure([
                'title', 'resource', 'abilities', 'columns', 'rows', 'meta' => ['page', 'last_page', 'total'],
            ]);
    }

    public function test_form_json_exposes_fields_and_values(): void
    {
        $this->actingAs($this->admin())
            ->getJson(route('admin.roles.create'))
            ->assertOk()
            ->assertJsonPath('mode', 'create')
            ->assertJsonStructure(['fields', 'values', 'abilities']);
    }

    public function test_store_update_and_destroy_answer_with_json(): void
    {
        $admin = $this->admin();

        $id = $this->actingAs($admin)
            ->postJson(route('admin.roles.store'), ['name' => 'Editors', 'slug' => 'editors'])
            ->assertCreated()
            ->assertJsonStructure(['message', 'id'])
            ->json('id');

        $this->actingAs($admin)
            ->putJson(route('admin.roles.update', $id), ['name' => 'Writers', 'slug' => 'editors'])
            ->assertOk()
            ->assertJsonPath('id', $id);

        $this->actingAs($admin)
            ->deleteJson(route('admin.roles.destroy', $id))
            ->assertOk()
            ->assertJsonStructure(['message']);
    }

    public function test_validation_errors_are_422_json(): void
    {
        $this->actingAs($this->admin())
            ->postJson(route('admin.roles.store'), [])
            ->assertUnprocessable()
            ->assertJsonStructure(['errors']);
    }

    public function test_browser_navigation_to_an_endpoint_gets_the_shell(): void
    {
        $this->withoutVite();

        $this->actingAs($this->admin())
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertViewIs('admin.spa');
    }

    public function test_unknown_paths_get_the_shell_for_browsers_and_404_for_json(): void
    {
        $this->withoutVite();
        $admin = $this->admin();

        $this->actingAs($admin)->get('/admin/does/not/exist')->assertOk()->assertViewIs('admin.spa');
        $this->actingAs($admin)->getJson('/admin/does/not/exist')->assertNotFound();
    }

    public function test_shell_needs_the_admin_access_permission(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin/roles')->assertForbidden();
    }

    public function test_navigation_points_into_the_app_without_an_app_segment(): void
    {
        $this->withoutVite();

        $html = $this->actingAs($this->admin())->get('/admin')->getContent();

        $this->assertStringContainsString('"to":"/admin/roles"', $html);
        $this->assertStringNotContainsString('/admin/app', $html);
    }

    public function test_profile_and_mail_settings_expose_forms_and_save(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->getJson('/admin/profile')
            ->assertOk()
            ->assertJsonPath('values.email', $admin->email)
            ->assertJsonPath('values.password', '');

        $this->actingAs($admin)
            ->putJson('/admin/profile', ['name' => 'Renamed', 'email' => $admin->email])
            ->assertOk();

        $this->assertSame('Renamed', $admin->fresh()->name);

        $this->actingAs($admin)
            ->getJson('/admin/mail-settings')
            ->assertOk()
            ->assertJsonPath('actions.0.method', 'POST')
            ->assertJsonMissingPath('values.secret');

        $this->actingAs($admin)
            ->putJson('/admin/mail-settings', [
                'mailer' => 'log',
                'from_address' => 'no-reply@example.com',
                'from_name' => 'Site',
            ])
            ->assertOk();
    }

    public function test_menu_settings_endpoint_returns_the_editable_fields(): void
    {
        $menu = Menu::create(['name' => ['en' => 'Main'], 'slug' => 'main']);

        $this->actingAs($this->admin())
            ->getJson(route('admin.menus.settings', $menu))
            ->assertOk()
            ->assertJsonPath('values.slug', 'main')
            ->assertJsonPath('values.name.en', 'Main')
            ->assertJsonStructure(['fields', 'locales']);
    }

    public function test_menu_can_be_renamed_through_the_settings_form(): void
    {
        $menu = Menu::create(['name' => ['en' => 'Main'], 'slug' => 'main']);

        $this->actingAs($this->admin())
            ->putJson(route('admin.menus.update', $menu), ['name' => ['en' => 'Primary'], 'slug' => 'primary', 'location' => null])
            ->assertOk();

        $this->assertSame('primary', $menu->fresh()->slug);
        $this->assertSame('Primary', $menu->fresh()->getTranslation('name', 'en'));
    }

    public function test_menu_can_be_saved_again_with_its_own_slug(): void
    {
        $menu = Menu::create(['name' => ['en' => 'Main'], 'slug' => 'main']);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->putJson(route('admin.menus.update', $menu), ['name' => ['en' => 'Main'], 'slug' => 'main', 'location' => null])
            ->assertOk();

        Menu::create(['name' => ['en' => 'Other'], 'slug' => 'other']);

        $this->actingAs($admin)
            ->putJson(route('admin.menus.update', $menu), ['name' => ['en' => 'Main'], 'slug' => 'other', 'location' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('slug');
    }

    public function test_menu_builder_offers_draft_pages_too(): void
    {
        $menu = Menu::create(['name' => ['en' => 'Main'], 'slug' => 'main']);
        $draft = Page::create(['title' => ['en' => 'draft page'], 'slug' => ['en' => 'draft-page'], 'status' => 'draft', 'robots' => 'index,follow']);

        $items = $this->actingAs($this->admin())
            ->getJson(route('admin.menus.manage', $menu))
            ->assertOk()
            ->json('itemTypes.0.items');

        $this->assertContains($draft->id, array_column($items, 'id'));
        $this->assertFalse(collect($items)->firstWhere('id', $draft->id)['published']);
    }

    public function test_the_same_page_can_be_added_to_a_menu_more_than_once(): void
    {
        $menu = Menu::create(['name' => ['en' => 'Main'], 'slug' => 'main']);
        $page = Page::create(['title' => ['en' => 'About'], 'slug' => ['en' => 'about'], 'status' => 'published', 'robots' => 'index,follow']);
        $admin = $this->admin();

        foreach ([1, 2] as $ignored) {
            $this->actingAs($admin)
                ->postJson(route('admin.menus.items.add'), ['menu_id' => $menu->id, 'label' => 'About', 'type' => 'page', 'item_id' => $page->id])
                ->assertSuccessful();
        }

        $this->assertSame(2, $menu->items()->where('item_id', $page->id)->count());
    }

    public function test_pages_list_honours_filters(): void
    {
        Page::create(['title' => ['en' => 'draft page'], 'slug' => ['en' => 'draft-page'], 'status' => 'draft', 'robots' => 'index,follow']);
        $published = Page::create(['title' => ['en' => 'published page'], 'slug' => ['en' => 'published-page'], 'status' => 'published', 'robots' => 'index,follow']);

        $rows = $this->actingAs($this->admin())
            ->getJson(route('admin.pages.index', ['status' => 'published']))
            ->assertOk()
            ->json('rows');

        $this->assertSame([$published->id], array_column($rows, 'id'));
    }

    public function test_a_page_can_be_saved_with_the_visual_page_builder(): void
    {
        $admin = $this->admin();

        $id = $this->actingAs($admin)->postJson(route('admin.pages.store'), [
            'title' => ['en' => 'Built'],
            'slug' => ['en' => 'built'],
            'status' => 'draft',
            'robots' => 'index,follow',
            'content' => ['mode' => 'builder', 'builder' => ['en' => ['html' => '<h1>Hi</h1>', 'css' => 'h1{color:red}', 'project' => '{"pages":[]}']]],
        ])->assertSuccessful()->json('id');

        $page = Page::findOrFail($id);

        $this->assertSame('builder', $page->content['mode']);
        $this->assertSame(['html' => '<h1>Hi</h1>', 'css' => 'h1{color:red}'], $page->builderContent('en'));

        $this->actingAs($admin)->putJson(route('admin.pages.update', $page), [
            'title' => ['en' => 'Built'],
            'slug' => ['en' => 'built'],
            'status' => 'draft',
            'robots' => 'index,follow',
            'content' => ['mode' => 'builder', 'builder' => ['it' => ['html' => '<h1>Ciao</h1>', 'css' => '', 'project' => '']]],
        ])->assertSuccessful();

        $this->assertSame('<h1>Hi</h1>', $page->fresh()->builderContent('en')['html'], 'other locales are preserved');
    }

    public function test_builder_pages_render_on_the_frontend_and_in_the_admin_preview(): void
    {
        $page = Page::create([
            'title' => ['en' => 'Built'],
            'slug' => ['en' => 'built'],
            'status' => 'draft',
            'robots' => 'index,follow',
            'content' => ['mode' => 'builder', 'builder' => ['en' => ['html' => '<h1 id="hi">Hello builder</h1>', 'css' => '#hi{color:red}', 'project' => '']]],
        ]);
        $admin = $this->admin();

        $this->actingAs($admin)->getJson(route('admin.pages.edit', $page))
            ->assertOk()
            ->assertJsonPath('preview_url', route('admin.pages.preview', $page));

        $this->actingAs($admin)->get(route('admin.pages.preview', $page).'?locale=en')
            ->assertOk()
            ->assertSee('Hello builder', false)
            ->assertSee('#hi{color:red}', false);

        $page->update(['status' => 'published', 'published_at' => now()]);

        auth()->logout();

        $this->get('/built')->assertOk()->assertSee('Hello builder', false);
    }

    public function test_a_page_can_be_duplicated_as_a_draft_with_a_unique_slug(): void
    {
        $source = Page::create([
            'title' => ['en' => 'About'],
            'slug' => ['en' => 'about'],
            'status' => 'published',
            'published_at' => now(),
            'robots' => 'index,follow',
        ]);
        $admin = $this->admin();

        $first = $this->actingAs($admin)->postJson(route('admin.pages.duplicate', $source))->assertCreated()->json('id');
        $second = $this->actingAs($admin)->postJson(route('admin.pages.duplicate', $source))->assertCreated()->json('id');

        $copy = Page::findOrFail($first);

        $this->assertSame('draft', $copy->status);
        $this->assertNull($copy->published_at);
        $this->assertSame('about-copy', $copy->getTranslation('slug', 'en'));
        $this->assertSame('about-copy-2', Page::findOrFail($second)->getTranslation('slug', 'en'));
        $this->assertStringStartsWith('About', $copy->getTranslation('title', 'en'));
        $this->assertSame('published', $source->fresh()->status);
    }

    public function test_pages_list_and_form_advertise_duplication(): void
    {
        $page = Page::create(['title' => ['en' => 'A'], 'slug' => ['en' => 'a'], 'status' => 'draft', 'robots' => 'index,follow']);
        $admin = $this->admin();

        $this->actingAs($admin)->getJson(route('admin.pages.index'))->assertJsonPath('abilities.duplicate', true);
        $this->actingAs($admin)->getJson(route('admin.pages.edit', $page))->assertJsonPath('abilities.duplicate', true);
        $this->actingAs($admin)->getJson(route('admin.roles.index'))->assertJsonPath('abilities.duplicate', false);
    }

    public function test_a_form_is_created_together_with_its_fields(): void
    {
        $response = $this->actingAs($this->admin())->postJson(route('admin.forms.store'), [
            'title' => 'Contact',
            'key' => 'contact',
            'status' => 'active',
            'form_fields' => [
                ['label' => 'Full name', 'type' => 'text', 'required' => '1', 'width' => '50'],
                ['label' => 'Email', 'name' => 'email_address', 'type' => 'email', 'width' => '50'],
                ['label' => 'Topic', 'type' => 'select', 'options' => "sales|Sales\nhelp|Help", 'width' => '100'],
            ],
        ])->assertCreated();

        $fields = Form::findOrFail($response->json('id'))->fieldRows;

        $this->assertSame(['full_name', 'email_address', 'topic'], $fields->pluck('name')->all());
        $this->assertSame([1, 2, 3], $fields->pluck('sort_order')->all());
        $this->assertTrue($fields[0]->required);
        $this->assertFalse($fields[1]->required);
        $this->assertSame('select', $fields[2]->type);
    }

    public function test_duplicate_field_keys_reject_the_form_and_create_nothing(): void
    {
        $this->actingAs($this->admin())->postJson(route('admin.forms.store'), [
            'title' => 'Contact',
            'key' => 'contact',
            'status' => 'active',
            'form_fields' => [
                ['label' => 'Email', 'type' => 'email'],
                ['label' => 'E-mail', 'name' => 'email', 'type' => 'email'],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors('form_fields.1.name');

        $this->assertSame(0, Form::count());
    }

    public function test_create_form_screen_offers_the_builder_but_edit_does_not(): void
    {
        $admin = $this->admin();
        $form = Form::create(['title' => 'F', 'key' => 'f', 'status' => 'draft']);

        $names = fn (array $json) => array_column($json['fields'], 'name');

        $this->assertContains('form_fields', $names($this->actingAs($admin)->getJson(route('admin.forms.create'))->assertOk()->json()));
        $this->assertNotContains('form_fields', $names($this->actingAs($admin)->getJson(route('admin.forms.edit', $form))->assertOk()->json()));
    }
}
