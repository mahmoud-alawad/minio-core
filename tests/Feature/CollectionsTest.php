<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;
use Minio\Models\CollectionItem;
use Minio\Models\Role;
use Minio\Support\AdminCrud;
use Minio\Support\Collections;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;

class CollectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['admin.collections' => ['testimonials' => [
            'label' => 'Testimonials',
            'fields' => [
                'author' => ['type' => 'text', 'label' => 'Author', 'rules' => ['required', 'string', 'max:100']],
                'quote' => ['type' => 'textarea', 'label' => 'Quote', 'rules' => ['required', 'string']],
            ],
        ], 'faqs' => [
            'label' => 'FAQs',
            'fields' => ['question' => ['type' => 'text', 'label' => 'Question', 'rules' => ['required', 'string']]],
        ]]]);

        Collections::register();

        // The public catch-all pages route would match before routes added in the test.
        $kept = new RouteCollection;
        foreach (Route::getRoutes() as $route) {
            if (! str_contains($route->uri(), '{slug}')) {
                $kept->add($route);
            }
        }
        Route::setRoutes($kept);

        // A different path prefix keeps the admin SPA fallback route from shadowing these test routes.
        Route::prefix('cmstest')->name('admin.')->middleware(['web', 'auth'])->group(function () {
            foreach (['testimonials', 'faqs'] as $key) {
                AdminCrud::register(config("admin.resources.collection_{$key}"));
            }
        });
        app('router')->getRoutes()->refreshNameLookups();

        $user = User::factory()->create();
        $user->roles()->attach(Role::create(['name' => ['en' => 'Super Admin'], 'slug' => 'super-admin', 'is_system' => true]));
        $this->actingAs($user);
    }

    public function test_a_collection_gets_crud_without_a_controller_or_model(): void
    {
        $this->postJson('/cmstest/testimonials', ['author' => 'Ada', 'quote' => 'Great.'])->assertSuccessful();
        $this->postJson('/cmstest/testimonials', ['author' => ''])->assertStatus(422);

        $item = CollectionItem::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('testimonials', $item->collection);
        $this->assertSame('Ada', $item->author);

        $this->putJson('/cmstest/testimonials/'.$item->id, ['author' => 'Ada L.', 'quote' => 'Great.'])->assertSuccessful();
        $this->assertSame('Ada L.', $item->fresh()->author);

        $this->getJson('/cmstest/testimonials')->assertOk()->assertJsonCount(1, 'rows');

        $this->deleteJson('/cmstest/testimonials/'.$item->id)->assertSuccessful();
        $this->assertSame(0, CollectionItem::withoutGlobalScopes()->count());
    }

    public function test_collections_are_isolated_from_each_other(): void
    {
        $this->postJson('/cmstest/testimonials', ['author' => 'Ada', 'quote' => 'Great.'])->assertSuccessful();
        $this->postJson('/cmstest/faqs', ['question' => 'Why?'])->assertSuccessful();

        $this->getJson('/cmstest/testimonials')->assertJsonCount(1, 'rows');
        $this->getJson('/cmstest/faqs')->assertJsonCount(1, 'rows');

        $faq = CollectionItem::withoutGlobalScopes()->where('collection', 'faqs')->firstOrFail();
        $this->getJson('/cmstest/testimonials/'.$faq->id.'/edit')->assertNotFound();
    }
}
