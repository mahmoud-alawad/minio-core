<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Minio\Models\Media;
use Minio\Models\MediaFolder;
use Minio\Models\Role;
use Minio\Services\MediaStorage;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();

        $user->roles()->attach(Role::create(['name' => ['en' => 'Super Admin'], 'slug' => 'super-admin', 'is_system' => true]));

        return $user;
    }

    public function test_image_uploads_get_dimensions_and_resized_variants(): void
    {
        Storage::fake('public');
        config(['cms.media_disk' => 'public']);

        $this->actingAs($this->admin())
            ->postJson(route('admin.media.store'), ['files' => [UploadedFile::fake()->image('photo.jpg', 2000, 1000)]])
            ->assertOk();

        $media = Media::firstOrFail();

        $this->assertSame([2000, 1000], [$media->width, $media->height]);
        $this->assertEqualsCanonicalizing(['thumb', 'medium', 'large'], array_keys($media->variants));
        $this->assertSame(320, $media->variants['thumb']['width']);
        $this->assertSame(800, $media->variants['medium']['width']);
        Storage::disk('public')->assertExists($media->variants['medium']['path']);
        $this->assertStringContainsString('variants/', $media->url('medium'));

        $paths = collect($media->variants)->pluck('path');

        app(MediaStorage::class)->delete($media);

        $paths->each(fn ($path) => Storage::disk('public')->assertMissing($path));
    }

    public function test_alt_text_caption_folder_and_focal_point_can_be_edited(): void
    {
        Storage::fake('public');
        config(['cms.media_disk' => 'public']);

        $admin = $this->admin();
        $this->actingAs($admin)->postJson(route('admin.media.store'), ['files' => [UploadedFile::fake()->image('a.jpg', 1000, 1000)]]);

        $media = Media::firstOrFail();
        $folder = MediaFolder::create(['name' => 'Products']);

        $this->actingAs($admin)->putJson(route('admin.media.update', $media), [
            'alt' => ['en' => 'A red chair', 'it' => ''],
            'caption' => 'Chair',
            'folder_id' => $folder->id,
            'focal_x' => 20,
            'focal_y' => 80,
        ])->assertOk()->assertJsonPath('item.alt.en', 'A red chair');

        $media->refresh();

        $this->assertSame('A red chair', $media->altText('en'));
        $this->assertSame('A red chair', media_alt($media->path, 'it'), 'falls back when the locale has no text');
        $this->assertSame($folder->id, $media->folder_id);
        $this->assertSame(20.0, $media->focal_x);

        $this->actingAs($admin)->getJson(route('admin.media.index', ['folder' => $folder->id]))
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('folders.0.count', 1);

        $this->actingAs($admin)->getJson(route('admin.media.index', ['folder' => 'root']))->assertJsonCount(0, 'items');

        $this->actingAs($admin)->deleteJson(route('admin.media.folders.destroy', $folder))->assertOk();

        $this->assertNull($media->fresh()->folder_id, 'files survive their folder');
    }

    public function test_media_can_be_filtered_by_type_and_moved_in_bulk(): void
    {
        Storage::fake('public');
        config(['cms.media_disk' => 'public']);

        $admin = $this->admin();
        $this->actingAs($admin)->postJson(route('admin.media.store'), ['files' => [
            UploadedFile::fake()->image('a.jpg', 100, 100),
            UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'),
        ]])->assertOk();

        $this->actingAs($admin)->getJson(route('admin.media.index', ['type' => 'image']))->assertJsonCount(1, 'items');
        $this->actingAs($admin)->getJson(route('admin.media.index', ['type' => 'document']))->assertJsonCount(1, 'items');

        $folder = MediaFolder::create(['name' => 'All']);

        $this->actingAs($admin)->postJson(route('admin.media.move'), ['ids' => Media::pluck('id')->all(), 'folder_id' => $folder->id])->assertOk();

        $this->assertSame(2, $folder->media()->count());
    }
}
