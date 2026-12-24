<?php

namespace Minio\Tests\Feature;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Minio\Events\ResourceDeleted;
use Minio\Events\ResourceSaved;
use Minio\Facades\Cms;
use Minio\Hooks\ResourceContext;
use Minio\Http\Controllers\Admin\EmailTemplateController;
use Minio\Http\Controllers\Admin\FieldGroupController;
use Minio\Http\Controllers\Admin\MenuController;
use Minio\Http\Controllers\Admin\PageController;
use Minio\Http\Controllers\Admin\UserController;
use Minio\Models\Page;
use Minio\Models\Role;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use UnexpectedValueException;

/**
 * Covers the extension points of the generic admin CRUD pipeline
 * (AdminController), exercised through the real "pages" admin routes.
 */
class CrudHooksTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Cms::flush();

        parent::tearDown();
    }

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

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function pageInput(string $title = 'Home', array $overrides = []): array
    {
        return array_merge([
            'title' => ['en' => $title],
            'slug' => ['en' => strtolower($title)],
            'status' => 'draft',
            'robots' => 'index,follow',
        ], $overrides);
    }

    private function createPage(string $title = 'Home', string $status = 'draft'): Page
    {
        return Page::create([
            'title' => ['en' => $title],
            'slug' => ['en' => strtolower($title)],
            'status' => $status,
            'robots' => 'index,follow',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Events: saved
    |--------------------------------------------------------------------------
    */

    public function test_creating_a_record_dispatches_resource_saved(): void
    {
        Event::fake([ResourceSaved::class]);

        $this->actingAs($this->admin())->post(route('admin.pages.store'), $this->pageInput());

        $page = Page::firstOrFail();

        Event::assertDispatched(ResourceSaved::class, fn (ResourceSaved $e) => $e->is('page')
            && $e->wasCreated === true
            && $e->model->is($page));
    }

    public function test_updating_a_record_dispatches_resource_saved(): void
    {
        $page = $this->createPage();

        Event::fake([ResourceSaved::class]);

        $this->actingAs($this->admin())->put(
            route('admin.pages.update', $page),
            $this->pageInput('Home', ['status' => 'published']),
        );

        Event::assertDispatched(ResourceSaved::class, fn (ResourceSaved $e) => $e->is('page')
            && $e->wasCreated === false
            && $e->model->is($page));
    }

    /*
    |--------------------------------------------------------------------------
    | Filters: validated / saving
    |--------------------------------------------------------------------------
    */

    public function test_saving_filter_changes_what_is_written(): void
    {
        Cms::filter('page.saving', function (array $data) {
            $data['robots'] = 'noindex,nofollow';

            return $data;
        });

        $this->actingAs($this->admin())->post(route('admin.pages.store'), $this->pageInput());

        $this->assertSame('noindex,nofollow', Page::firstOrFail()->robots);
    }

    public function test_validated_filter_changes_the_input_before_it_is_processed(): void
    {
        Cms::filter('page.validated', function (array $data) {
            $data['status'] = 'private';

            return $data;
        });

        $this->actingAs($this->admin())->post(route('admin.pages.store'), $this->pageInput());

        $this->assertSame('private', Page::firstOrFail()->status);
    }

    public function test_saving_filter_receives_the_context_for_create_and_update(): void
    {
        $contexts = [];

        Cms::filter('page.saving', function (array $data, ResourceContext $context) use (&$contexts) {
            $contexts[] = [$context->resource, $context->isCreating(), $context->item?->getKey()];

            return $data;
        });

        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.pages.store'), $this->pageInput());
        $page = Page::firstOrFail();

        $this->actingAs($admin)->put(route('admin.pages.update', $page), $this->pageInput());

        $this->assertSame([
            ['page', true, null],
            ['page', false, $page->getKey()],
        ], $contexts);
    }

    public function test_a_filter_that_forgets_to_return_the_data_fails_with_a_clear_message(): void
    {
        $this->withoutExceptionHandling();

        Cms::filter('page.saving', fn (array $data) => null);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('[page.saving] filter must return an array');

        $this->actingAs($this->admin())->post(route('admin.pages.store'), $this->pageInput());
    }

    public function test_an_exception_from_a_saving_filter_vetoes_the_save(): void
    {
        $this->withoutExceptionHandling();

        Cms::filter('page.saving', function () {
            throw new \DomainException('not allowed');
        });

        try {
            $this->actingAs($this->admin())->post(route('admin.pages.store'), $this->pageInput());
            $this->fail('The exception from the filter should have propagated.');
        } catch (\DomainException) {
            $this->assertSame(0, Page::count());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Filters: fields / columns / query
    |--------------------------------------------------------------------------
    */

    public function test_fields_filter_changes_the_rules_used_for_validation(): void
    {
        Cms::filter('page.fields', function (array $fields) {
            $fields['meta_title']['rules'] = ['required', 'string'];

            return $fields;
        });

        $response = $this->actingAs($this->admin())
            ->post(route('admin.pages.store'), $this->pageInput());

        $response->assertSessionHasErrors('meta_title.en');
        $this->assertSame(0, Page::count());
    }

    public function test_pages_list_honours_the_query_filter(): void
    {
        $this->withoutVite();

        $this->createPage('Visible', 'published');
        $this->createPage('Hidden', 'draft');

        Cms::filter('page.query', fn (Builder $query) => $query->where('status', 'published'));

        $response = $this->actingAs($this->admin())->getJson(route('admin.pages.index'));

        $response->assertOk();
        $this->assertSame(
            ['Visible'],
            collect($response->json('rows'))->pluck('cells.title')->map(fn ($title) => (string) $title)->all(),
        );
    }

    public function test_query_filter_must_return_a_query_builder(): void
    {
        $this->withoutVite();
        $this->withoutExceptionHandling();

        Cms::filter('page.query', fn () => 'nope');

        $this->expectException(UnexpectedValueException::class);

        $this->actingAs($this->admin())->getJson(route('admin.pages.index'));
    }

    public function test_columns_filter_can_remove_a_column(): void
    {
        $this->withoutVite();

        Cms::filter('page.columns', function (array $columns) {
            unset($columns['robots']);

            return $columns;
        });

        $response = $this->actingAs($this->admin())->getJson(route('admin.pages.index'));

        $response->assertOk();
        $columns = collect($response->json('columns'))->pluck('name')->all();
        $this->assertNotContains('robots', $columns);
        $this->assertContains('status', $columns);
    }

    /*
    |--------------------------------------------------------------------------
    | Delete: filter + event
    |--------------------------------------------------------------------------
    */

    public function test_deleting_a_record_dispatches_resource_deleted(): void
    {
        $page = $this->createPage();

        Event::fake([ResourceDeleted::class]);

        $this->actingAs($this->admin())->delete(route('admin.pages.destroy', $page))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($page);

        Event::assertDispatched(ResourceDeleted::class, fn (ResourceDeleted $e) => $e->is('page')
            && $e->model->is($page));
    }

    public function test_deleting_filter_can_block_a_delete(): void
    {
        $page = $this->createPage();

        Event::fake([ResourceDeleted::class]);

        Cms::filter('page.deleting', fn (bool $allowed, ResourceContext $context) => false);

        $this->actingAs($this->admin())->delete(route('admin.pages.destroy', $page))
            ->assertSessionHas('error')
            ->assertSessionMissing('success');

        $this->assertNotSoftDeleted($page);
        Event::assertNotDispatched(ResourceDeleted::class);
    }

    public function test_a_deleting_filter_that_forgets_to_return_does_not_block(): void
    {
        $page = $this->createPage();

        Cms::filter('page.deleting', function () {
            // No return: must not be read as a veto.
        });

        $this->actingAs($this->admin())->delete(route('admin.pages.destroy', $page))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($page);
    }

    public function test_bulk_delete_runs_model_events_the_filter_and_the_event_per_record(): void
    {
        $keep = $this->createPage('Keep');
        $first = $this->createPage('First');
        $second = $this->createPage('Second');

        // Regression: bulkDestroy used a single query DELETE, which skips
        // Eloquent model events, so nothing could react to the deletions.
        $modelEvents = 0;
        Page::deleting(function () use (&$modelEvents) {
            $modelEvents++;
        });

        Event::fake([ResourceDeleted::class]);

        Cms::filter('page.deleting', fn (bool $allowed, ResourceContext $context) => $context->item->isNot($keep));

        $this->actingAs($this->admin())->delete(route('admin.pages.bulk-destroy'), [
            'ids' => [$keep->getKey(), $first->getKey(), $second->getKey()],
        ])
            ->assertSessionHas('success')
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted($keep);
        $this->assertSoftDeleted($first);
        $this->assertSoftDeleted($second);

        $this->assertSame(2, $modelEvents);
        Event::assertDispatchedTimes(ResourceDeleted::class, 2);
    }

    public function test_bulk_delete_reports_only_an_error_when_everything_is_blocked(): void
    {
        $page = $this->createPage();

        Cms::filter('page.deleting', fn () => false);

        $this->actingAs($this->admin())->delete(route('admin.pages.bulk-destroy'), [
            'ids' => [$page->getKey()],
        ])
            ->assertSessionHas('error')
            ->assertSessionMissing('success');

        $this->assertNotSoftDeleted($page);
    }

    /*
    |--------------------------------------------------------------------------
    | Resource keys
    |--------------------------------------------------------------------------
    */

    #[DataProvider('resourceKeys')]
    public function test_resource_key_is_derived_from_the_controller(string $controller, string $expected): void
    {
        $instance = (new \ReflectionClass($controller))->newInstanceWithoutConstructor();

        $method = new ReflectionMethod($controller, 'resourceKey');

        $this->assertSame($expected, $method->invoke($instance));
    }

    /**
     * Guards against a method added to AdminController clashing with one a
     * subclass already declares: PHP then refuses to load the subclass at all
     * (fatal error), and `php -l` does not detect it.
     */
    public function test_every_admin_controller_can_be_loaded(): void
    {
        $files = glob(dirname(__DIR__, 2).'/src/Http/Controllers/Admin/*Controller.php');

        $this->assertNotEmpty($files);

        foreach ($files as $file) {
            $class = 'Minio\\Http\\Controllers\\Admin\\'.basename($file, '.php');

            $this->assertTrue(class_exists($class), "Cannot load [{$class}].");
        }
    }

    /**
     * @return array<string, array{0: class-string, 1: string}>
     */
    public static function resourceKeys(): array
    {
        return [
            'pages' => [PageController::class, 'page'],
            'users' => [UserController::class, 'user'],
            'menus' => [MenuController::class, 'menu'],
            'email templates' => [EmailTemplateController::class, 'email_template'],
            'field groups' => [FieldGroupController::class, 'field_group'],
        ];
    }
}
