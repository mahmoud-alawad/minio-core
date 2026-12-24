<?php

namespace Minio\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Minio\CmsManager;
use Minio\Collections\Collection;
use Minio\Collections\CollectionDefinition;
use Minio\Collections\CollectionRegistry;
use Minio\Collections\Fields\Select;
use Minio\Collections\Fields\Text;
use Minio\Collections\Fields\Toggle;
use Minio\Events\CmsBooting;
use Minio\Facades\Cms;
use Minio\Models\CollectionItem;
use Minio\Models\Role;
use Minio\Plugins\Plugin;
use Minio\Support\AdminCrud;
use Minio\Support\Collections;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;

class CollectionBuilderTest extends TestCase
{
    use RefreshDatabase;

    public function test_fluent_fields_convert_to_the_array_format(): void
    {
        $text = Text::make('title')->label('Heading')->required()->width(50)->placeholder('Type')->help('Shown on the card')->toArray();

        $this->assertSame('text', $text['type']);
        $this->assertSame('Heading', $text['label']);
        $this->assertSame(['required', 'string', 'max:255'], $text['rules']);
        $this->assertSame(50, $text['width']);
        $this->assertSame('Shown on the card', $text['description']);

        $optional = Toggle::make('is_active')->default(true)->toArray();
        $this->assertSame(['nullable', 'boolean'], $optional['rules']);
        $this->assertTrue($optional['default_value']);

        $select = Select::make('status')->options(['a' => 'A', 'b' => 'B'])->toArray();
        $this->assertContains('in:a,b', $select['rules']);
        $this->assertSame(['a' => 'A', 'b' => 'B'], $select['options']);
    }

    public function test_a_collection_converts_to_a_definition_array(): void
    {
        $definition = Collection::make('services')
            ->label('Services')
            ->model(BuilderService::class)
            ->fields([Text::make('title')->required(), Text::make('slug')])
            ->columns(['title'])
            ->toArray();

        $this->assertSame('Services', $definition['label']);
        $this->assertSame(BuilderService::class, $definition['model']);
        $this->assertSame(['title', 'slug'], array_keys($definition['fields']));
        $this->assertSame('Title', $definition['columns']['title']['label']);
    }

    public function test_code_collections_are_merged_with_config_collections(): void
    {
        config(['admin.collections' => ['faqs' => ['label' => 'FAQs', 'fields' => []]]]);

        Cms::collection(Collection::make('services')->fields([Text::make('title')]));
        Cms::collection(BuilderDefinition::class);

        $keys = array_keys(Collections::definitions());

        $this->assertContains('faqs', $keys);
        $this->assertContains('services', $keys);
        $this->assertContains('builder_defined', $keys);
    }

    public function test_a_collection_can_store_records_in_its_own_model(): void
    {
        Schema::create('builder_services', function ($table) {
            $table->id();
            $table->string('title');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Cms::collection(
            Collection::make('services')
                ->model(BuilderService::class)
                ->fields([Text::make('title')->required(), Toggle::make('is_active')])
        );

        $this->mountCollectionRoutes('services');

        $this->postJson('/cmstest/services', ['title' => 'Plumbing'])->assertSuccessful();
        $this->postJson('/cmstest/services', ['title' => ''])->assertStatus(422);

        $this->assertSame(1, BuilderService::count());
        $this->assertSame(0, CollectionItem::withoutGlobalScopes()->count());

        $service = BuilderService::firstOrFail();
        $this->putJson('/cmstest/services/'.$service->id, ['title' => 'Heating'])->assertSuccessful();
        $this->assertSame('Heating', $service->fresh()->title);

        $this->getJson('/cmstest/services')->assertOk()->assertJsonCount(1, 'rows');
        $this->deleteJson('/cmstest/services/'.$service->id)->assertSuccessful();
        $this->assertSame(0, BuilderService::count());
    }

    public function test_a_plugin_can_add_a_collection_and_fields_to_an_existing_resource(): void
    {
        Cms::plugin(BuilderPlugin::class);

        $this->assertTrue(app(CollectionRegistry::class)->has('plugin_items'));

        $fields = Cms::applyFilters('page.fields', ['title' => ['type' => 'text']]);

        $this->assertArrayHasKey('plugin_note', $fields);
        $this->assertSame('text', $fields['plugin_note']['type']);
    }

    public function test_a_plugin_can_be_disabled_from_config(): void
    {
        config(['cms.disabled_plugins' => ['builder-plugin']]);

        Cms::plugin(BuilderPlugin::class);

        $this->assertFalse(app(CollectionRegistry::class)->has('plugin_items'));
    }

    public function test_the_same_plugin_is_only_registered_once(): void
    {
        BuilderPlugin::$registered = 0;

        Cms::plugin(BuilderPlugin::class);
        Cms::plugin(BuilderPlugin::class);

        $this->assertSame(1, BuilderPlugin::$registered);
    }

    public function test_the_facade_still_forwards_filters(): void
    {
        $this->assertInstanceOf(CmsManager::class, app(CmsManager::class));

        Cms::filter('builder.test', fn (string $value) => $value.'!');

        $this->assertSame('hi!', Cms::applyFilters('builder.test', 'hi'));
    }

    public function test_a_listener_can_register_collections_and_plugins_without_a_provider(): void
    {
        Event::listen(CmsBooting::class, function (CmsBooting $event) {
            $event->cms->collection(Collection::make('from_listener')->fields([Text::make('title')]));
            $event->cms->plugin(BuilderPlugin::class);
        });

        app(CmsManager::class)->bootPlugins();

        $registry = app(CollectionRegistry::class);
        $this->assertTrue($registry->has('from_listener'));
        $this->assertTrue($registry->has('plugin_items'));
    }

    public function test_classes_in_the_discovery_folders_are_registered_automatically(): void
    {
        $directory = app_path('Cms/DiscoveryTest');
        File::ensureDirectoryExists($directory);
        File::put($directory.'/FoundCollection.php', <<<'PHP'
<?php

namespace App\Cms\DiscoveryTest;

use Minio\Collections\Collection;
use Minio\Collections\CollectionDefinition;
use Minio\Collections\Fields\Text;

class FoundCollection implements CollectionDefinition
{
    public static function definition(): Collection
    {
        return Collection::make('found')->fields([Text::make('title')]);
    }
}
PHP);

        try {
            require_once $directory.'/FoundCollection.php';
            config(['cms.discover.collections' => $directory, 'cms.discover.plugins' => null]);

            app(CmsManager::class)->bootPlugins();

            $this->assertTrue(app(CollectionRegistry::class)->has('found'));
        } finally {
            File::deleteDirectory(app_path('Cms/DiscoveryTest'));
        }
    }

    public function test_discovery_can_be_switched_off(): void
    {
        config(['cms.discover.collections' => null, 'cms.discover.plugins' => null]);

        app(CmsManager::class)->bootPlugins();

        $this->assertFalse(app(CollectionRegistry::class)->has('found'));
    }

    private function mountCollectionRoutes(string $key): void
    {
        Collections::register();

        $kept = new RouteCollection;
        foreach (Route::getRoutes() as $route) {
            if (! str_contains($route->uri(), '{slug}')) {
                $kept->add($route);
            }
        }
        Route::setRoutes($kept);

        Route::prefix('cmstest')->name('admin.')->middleware(['web', 'auth'])->group(function () use ($key) {
            AdminCrud::register(config("admin.resources.collection_{$key}"));
        });
        app('router')->getRoutes()->refreshNameLookups();

        $user = User::factory()->create();
        $user->roles()->attach(Role::create(['name' => ['en' => 'Super Admin'], 'slug' => 'super-admin', 'is_system' => true]));
        $this->actingAs($user);
    }
}

class BuilderService extends Model
{
    protected $table = 'builder_services';

    protected $guarded = [];
}

class BuilderDefinition implements CollectionDefinition
{
    public static function definition(): Collection
    {
        return Collection::make('builder_defined')->fields([Text::make('title')]);
    }
}

class BuilderPlugin implements Plugin
{
    public static int $registered = 0;

    public function name(): string
    {
        return 'builder-plugin';
    }

    public function register(CmsManager $cms): void
    {
        self::$registered++;

        $cms->collection(Collection::make('plugin_items')->fields([Text::make('title')]));
        $cms->addFields('page', [Text::make('plugin_note')]);
    }
}
