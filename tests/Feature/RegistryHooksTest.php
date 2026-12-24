<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Minio\Facades\Cms;
use Minio\Models\BlockType;
use Minio\Models\Page;
use Minio\Models\Role;
use Minio\Services\Admin\AdminMenu;
use Minio\Support\BlockRegistry;
use Minio\Support\MenuItemTypes;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;

class RegistryHooksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Cms::flush();
        MenuItemTypes::unregister('product');
        app(BlockRegistry::class)->unregister('hero');
        app(BlockRegistry::class)->unregister('cta');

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

    // ---- blocks ------------------------------------------------------------

    public function test_registered_block_is_listed_next_to_database_blocks(): void
    {
        BlockType::create(['key' => 'faq', 'name' => 'FAQ']);
        app(BlockRegistry::class)->register('hero', 'Hero', ['title' => ['type' => 'text', 'translatable' => true]]);

        $definitions = app(BlockRegistry::class)->definitions();

        $this->assertSame(['faq', 'hero'], array_keys($definitions));
        $this->assertSame('Hero', $definitions['hero']['label']);
        $this->assertSame(['title'], array_keys(app(BlockRegistry::class)->fields('hero')));
        $this->assertSame([], app(BlockRegistry::class)->fields('missing'));
        $this->assertSame([], app(BlockRegistry::class)->fields(null));
    }

    public function test_registered_block_wins_over_a_database_block_with_the_same_key(): void
    {
        BlockType::create(['key' => 'hero', 'name' => 'DB hero']);
        app(BlockRegistry::class)->register('hero', 'Code hero');

        $this->assertSame('Code hero', app(BlockRegistry::class)->definitions()['hero']['label']);
    }

    public function test_blocks_filter_can_add_and_remove(): void
    {
        BlockType::create(['key' => 'faq', 'name' => 'FAQ']);
        Cms::filter('blocks.types', function (array $blocks) {
            unset($blocks['faq']);
            $blocks['cta'] = ['key' => 'cta', 'label' => 'CTA', 'fields' => []];

            return $blocks;
        });

        $this->assertSame(['cta'], array_keys(app(BlockRegistry::class)->definitions()));
    }

    public function test_blocks_filter_must_return_an_array(): void
    {
        Cms::filter('blocks.types', fn () => null);

        $this->expectException(\UnexpectedValueException::class);
        app(BlockRegistry::class)->definitions();
    }

    public function test_page_resolves_translatable_fields_of_a_registered_block(): void
    {
        app(BlockRegistry::class)->register('hero', 'Hero', ['title' => ['type' => 'text', 'translatable' => true]]);

        $page = Page::create([
            'title' => ['en' => 'P'], 'slug' => ['en' => 'p'], 'status' => 'draft', 'robots' => 'index,follow',
            'content' => ['mode' => 'blocks', 'blocks' => [
                ['id' => '1', 'type' => 'hero', 'data' => ['title' => ['en' => 'Hello', 'it' => 'Ciao']]],
            ]],
        ]);

        $this->assertSame('Hello', $page->contentBlocks('en')[0]['data']['title']);
        $this->assertSame('Ciao', $page->contentBlocks('it')[0]['data']['title']);
    }

    public function test_page_builder_offers_registered_blocks(): void
    {
        app(BlockRegistry::class)->register('hero', 'Zebra Hero Block');

        $this->actingAs($this->admin())
            ->getJson(route('admin.pages.create'))
            ->assertOk()
            ->assertSee('Zebra Hero Block');
    }

    // ---- menu item types ---------------------------------------------------

    private function productType(): array
    {
        return [
            'label' => 'Products',
            'items' => fn (string $locale) => [],
            'resolveUrl' => fn (int $id, string $locale) => "/p/{$id}",
        ];
    }

    public function test_menu_item_type_can_be_registered(): void
    {
        $this->assertFalse(MenuItemTypes::exists('product'));

        MenuItemTypes::register('product', $this->productType());

        $this->assertTrue(MenuItemTypes::exists('product'));
        $this->assertContains('product', MenuItemTypes::keys());
        $this->assertContains('page', MenuItemTypes::keys());
    }

    public function test_menu_item_type_filter(): void
    {
        Cms::filter('menus.item_types', function (array $types) {
            $types['product'] = $this->productType();
            unset($types['page']);

            return $types;
        });

        $this->assertSame(['product'], MenuItemTypes::keys());
    }

    public function test_menu_item_types_filter_must_return_an_array(): void
    {
        Cms::filter('menus.item_types', fn () => 1);

        $this->expectException(\UnexpectedValueException::class);
        MenuItemTypes::definitions();
    }

    // ---- menu locations ----------------------------------------------------

    public function test_menu_locations_filter(): void
    {
        Cms::filter('menus.locations', fn (array $l) => [...$l, 'sidebar' => 'Quirky Sidebar Zone']);

        $this->actingAs($this->admin())
            ->getJson(route('admin.menus.create'))
            ->assertOk()
            ->assertSee('Quirky Sidebar Zone');
    }

    // ---- admin navigation --------------------------------------------------

    public function test_admin_navigation_filters(): void
    {
        $this->actingAs($this->admin());

        Cms::filter('admin.navigation', function (array $nav) {
            $nav[] = [
                'label' => 'Shop',
                'items' => [['label' => 'Orders', 'icon' => 'circle', 'url' => '/admin/orders', 'route' => ['admin.orders.*']]],
            ];

            return $nav;
        });

        $sections = app(AdminMenu::class)->build();
        $last = end($sections);

        $this->assertSame('Shop', $last['label']);
        $this->assertSame('Orders', $last['items'][0]['label']);

        Cms::filter('admin.menu', fn (array $sections) => array_slice($sections, 0, 1));

        $this->assertCount(1, app(AdminMenu::class)->build());
    }

    public function test_admin_menu_filters_must_return_arrays(): void
    {
        Cms::filter('admin.navigation', fn () => 'x');

        $this->expectException(\UnexpectedValueException::class);
        app(AdminMenu::class)->build();
    }
}
