<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Minio\Events\MediaDeleted;
use Minio\Events\MediaUploaded;
use Minio\Events\MediaUploading;
use Minio\Facades\Cms;
use Minio\Models\Media;
use Minio\Models\Page;
use Minio\Models\Role;
use Minio\Services\MediaStorage;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;
use UnexpectedValueException;

/**
 * Covers MediaStorage (the single place that stores and deletes media) and
 * its extension points, through the real admin routes where possible.
 */
class MediaHooksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['cms.media_disk' => 'public']);

        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        Cms::flush();

        parent::tearDown();
    }

    private ?User $admin = null;

    private function admin(): User
    {
        if ($this->admin === null) {
            $this->admin = User::factory()->create();

            $this->admin->roles()->attach(Role::create([
                'name' => ['en' => 'Super Admin'],
                'slug' => 'super-admin',
                'is_system' => true,
            ]));
        }

        return $this->admin;
    }

    private function storage(): MediaStorage
    {
        return app(MediaStorage::class);
    }

    private function upload(UploadedFile ...$files)
    {
        return $this->actingAs($this->admin())->post(route('admin.media.store'), ['files' => $files]);
    }

    private function createMedia(string $name = 'doc.pdf'): Media
    {
        $path = "uploads/media/{$name}";
        Storage::disk('public')->put($path, 'content');

        return Media::create([
            'disk' => 'public',
            'path' => $path,
            'name' => $name,
            'mime_type' => 'application/pdf',
            'size' => 7,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Upload from the media library
    |--------------------------------------------------------------------------
    */

    public function test_library_upload_stores_the_file_and_dispatches_events(): void
    {
        Event::fake([MediaUploading::class, MediaUploaded::class]);

        $this->upload(UploadedFile::fake()->image('photo.jpg'))->assertSessionHas('success');

        $media = Media::firstOrFail();

        $this->assertSame('uploads/media/photo.jpg', $media->path);
        Storage::disk('public')->assertExists('uploads/media/photo.jpg');

        Event::assertDispatched(MediaUploading::class, fn (MediaUploading $e) => $e->disk === 'public'
            && $e->directory === 'uploads/media'
            && $e->name === 'photo.jpg');

        Event::assertDispatched(MediaUploaded::class, fn (MediaUploaded $e) => $e->media->is($media));
    }

    public function test_directory_and_filename_filters_change_where_and_how_the_file_is_stored(): void
    {
        Cms::filter('media.directory', fn (string $directory) => $directory.'/2026');
        Cms::filter('media.filename', fn (string $name) => str_replace(' ', '-', strtolower($name)));

        $this->upload(UploadedFile::fake()->image('My Photo.jpg'));

        $this->assertSame('uploads/media/2026/my-photo.jpg', Media::firstOrFail()->path);
        Storage::disk('public')->assertExists('uploads/media/2026/my-photo.jpg');
    }

    public function test_duplicate_names_are_still_made_unique_after_the_filename_filter(): void
    {
        Cms::filter('media.filename', fn (string $name) => str_replace(' ', '-', strtolower($name)));

        $this->upload(UploadedFile::fake()->image('My Photo.jpg'));
        $this->upload(UploadedFile::fake()->image('My Photo.jpg'));

        $this->assertEqualsCanonicalizing(
            ['my-photo.jpg', 'my-photo-(1).jpg'],
            Media::pluck('name')->all(),
        );
    }

    public function test_filename_filter_cannot_escape_the_directory(): void
    {
        Cms::filter('media.filename', fn () => '../../evil.jpg');

        $this->upload(UploadedFile::fake()->image('photo.jpg'));

        $this->assertSame('uploads/media/evil.jpg', Media::firstOrFail()->path);
    }

    public function test_directory_filter_must_return_a_string(): void
    {
        Cms::filter('media.directory', fn () => ['nope']);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('[media.directory]');

        $this->storage()->store(UploadedFile::fake()->image('photo.jpg'), 'uploads/media');
    }

    public function test_allowed_mimes_filter_changes_which_extensions_are_accepted(): void
    {
        Cms::filter('media.allowed_mimes', fn (array $extensions) => array_values(array_diff($extensions, ['png'])));

        $this->upload(UploadedFile::fake()->image('logo.png'))->assertSessionHasErrors('files.0');

        $this->assertSame(0, Media::count());

        $this->upload(UploadedFile::fake()->image('logo.jpg'));

        $this->assertSame(1, Media::count());
    }

    public function test_an_exception_from_a_media_uploading_listener_vetoes_the_upload(): void
    {
        $this->withoutExceptionHandling();

        Event::listen(MediaUploading::class, function () {
            throw new \DomainException('rejected');
        });

        try {
            $this->upload(UploadedFile::fake()->image('photo.jpg'));
            $this->fail('The listener exception should have propagated.');
        } catch (\DomainException) {
            $this->assertSame(0, Media::count());
            $this->assertSame([], Storage::disk('public')->allFiles());
        }
    }

    public function test_a_media_uploading_listener_can_process_the_file_before_it_is_stored(): void
    {
        Event::listen(MediaUploading::class, function (MediaUploading $event) {
            file_put_contents($event->file->getRealPath(), 'PROCESSED');
        });

        $this->storage()->store(
            UploadedFile::fake()->createWithContent('note.txt', 'original'),
            'uploads/media',
        );

        $this->assertSame('PROCESSED', Storage::disk('public')->get('uploads/media/note.txt'));
    }

    public function test_svg_is_sanitized_even_if_a_listener_reintroduces_active_content(): void
    {
        Event::listen(MediaUploading::class, function (MediaUploading $event) {
            file_put_contents(
                $event->file->getRealPath(),
                '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script><rect width="1" height="1"/></svg>',
            );
        });

        $this->storage()->store(
            UploadedFile::fake()->createWithContent('icon.svg', '<svg xmlns="http://www.w3.org/2000/svg"><rect/></svg>'),
            'uploads/media',
        );

        $stored = Storage::disk('public')->get('uploads/media/icon.svg');

        $this->assertStringNotContainsString('<script', $stored);
        $this->assertStringContainsString('<rect', $stored);
    }

    /*
    |--------------------------------------------------------------------------
    | Behavior preserved from the two upload paths this replaced
    |--------------------------------------------------------------------------
    */

    public function test_mime_mismatch_is_rejected_when_requested_as_the_media_library_does(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("File type mismatch for 'fake.jpg'.");

        $this->storage()->store(
            UploadedFile::fake()->create('fake.jpg', 10, 'application/pdf'),
            'uploads/media',
            'public',
            verifyMime: true,
        );
    }

    public function test_mime_mismatch_is_not_checked_by_default_as_form_fields_never_did(): void
    {
        $media = $this->storage()->store(
            UploadedFile::fake()->create('fake.jpg', 10, 'application/pdf'),
            'uploads/media',
        );

        $this->assertSame('uploads/media/fake.jpg', $media->path);
    }

    public function test_mime_map_filter_changes_the_expected_mime_type(): void
    {
        Cms::filter('media.mime_map', function (array $map) {
            unset($map['jpg']);

            return $map;
        });

        $media = $this->storage()->store(
            UploadedFile::fake()->create('fake.jpg', 10, 'application/pdf'),
            'uploads/media',
            'public',
            verifyMime: true,
        );

        $this->assertSame('uploads/media/fake.jpg', $media->path);
    }

    public function test_disallowed_extension_is_rejected_by_the_service(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("File type 'exe' is not allowed.");

        $this->storage()->store(UploadedFile::fake()->create('run.exe', 10), 'uploads/media');
    }

    public function test_duplicate_detection_is_scoped_to_the_disk(): void
    {
        $file = UploadedFile::fake()->image('photo.jpg');

        Media::create([
            'disk' => 'other',
            'path' => 'x/photo.jpg',
            'name' => 'photo.jpg',
            'mime_type' => 'image/jpeg',
            'size' => $file->getSize(),
        ]);

        $media = $this->storage()->store($file, 'uploads/media', 'public');

        $this->assertSame('photo.jpg', $media->name);
    }

    /*
    |--------------------------------------------------------------------------
    | Uploads from a form field go through the same pipeline
    |--------------------------------------------------------------------------
    */

    /**
     * @return array<string, mixed>
     */
    private function pageInput(array $overrides = []): array
    {
        return array_merge([
            'title' => ['en' => 'Home'],
            'slug' => ['en' => 'home'],
            'status' => 'draft',
            'robots' => 'index,follow',
        ], $overrides);
    }

    public function test_form_field_upload_dispatches_media_events_and_registers_the_file(): void
    {
        Event::fake([MediaUploading::class, MediaUploaded::class]);

        $this->actingAs($this->admin())->post(route('admin.pages.store'), $this->pageInput([
            'thumbnail' => ['en' => UploadedFile::fake()->image('cover.jpg')],
        ]));

        $page = Page::firstOrFail();
        $media = Media::firstOrFail();

        $this->assertSame($media->path, $page->getTranslation('thumbnail', 'en'));
        $this->assertSame('uploads/page/cover.jpg', $media->path);
        Storage::disk('public')->assertExists($media->path);

        Event::assertDispatched(MediaUploading::class);
        Event::assertDispatched(MediaUploaded::class, fn (MediaUploaded $e) => $e->media->is($media));
    }

    public function test_directory_filter_also_applies_to_form_field_uploads(): void
    {
        Cms::filter('media.directory', fn (string $directory) => 'tenant-1/'.$directory);

        $this->actingAs($this->admin())->post(route('admin.pages.store'), $this->pageInput([
            'thumbnail' => ['en' => UploadedFile::fake()->image('cover.jpg')],
        ]));

        $this->assertSame('tenant-1/uploads/page/cover.jpg', Page::firstOrFail()->getTranslation('thumbnail', 'en'));
    }

    public function test_replacing_a_form_field_file_removes_the_old_file_without_a_deleted_event(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.pages.store'), $this->pageInput([
            'thumbnail' => ['en' => UploadedFile::fake()->image('old.jpg')],
        ]));

        $page = Page::firstOrFail();
        $old = $page->getTranslation('thumbnail', 'en');

        Event::fake([MediaDeleted::class]);

        $this->actingAs($admin)->put(route('admin.pages.update', $page), $this->pageInput([
            'thumbnail' => ['en' => UploadedFile::fake()->image('new.jpg')],
        ]));

        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($page->fresh()->getTranslation('thumbnail', 'en'));
        Event::assertNotDispatched(MediaDeleted::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Delete
    |--------------------------------------------------------------------------
    */

    public function test_deleting_media_removes_file_and_record_and_dispatches_the_event(): void
    {
        $media = $this->createMedia();

        Event::fake([MediaDeleted::class]);

        $this->actingAs($this->admin())->delete(route('admin.media.destroy', $media))
            ->assertSessionHas('success');

        $this->assertModelMissing($media);
        Storage::disk('public')->assertMissing('uploads/media/doc.pdf');

        Event::assertDispatched(MediaDeleted::class, fn (MediaDeleted $e) => $e->media->is($media));
    }

    public function test_deleting_filter_can_block_a_media_delete(): void
    {
        $media = $this->createMedia();

        Event::fake([MediaDeleted::class]);

        Cms::filter('media.deleting', fn (bool $allowed, Media $item) => false);

        $this->actingAs($this->admin())->delete(route('admin.media.destroy', $media))
            ->assertSessionHas('error')
            ->assertSessionMissing('success');

        $this->assertModelExists($media);
        Storage::disk('public')->assertExists('uploads/media/doc.pdf');
        Event::assertNotDispatched(MediaDeleted::class);
    }

    public function test_a_deleting_filter_that_forgets_to_return_does_not_block(): void
    {
        $media = $this->createMedia();

        Cms::filter('media.deleting', function () {
            // No return: must not be read as a veto.
        });

        $this->actingAs($this->admin())->delete(route('admin.media.destroy', $media))
            ->assertSessionHas('success');

        $this->assertModelMissing($media);
    }

    public function test_bulk_delete_dispatches_per_item_and_reports_blocked_ones(): void
    {
        $keep = $this->createMedia('keep.pdf');
        $first = $this->createMedia('first.pdf');
        $second = $this->createMedia('second.pdf');

        Event::fake([MediaDeleted::class]);

        Cms::filter('media.deleting', fn (bool $allowed, Media $item) => $item->isNot($keep));

        $this->actingAs($this->admin())->delete(route('admin.media.bulkDestroy'), [
            'ids' => [$keep->id, $first->id, $second->id],
        ])
            ->assertSessionHas('success')
            ->assertSessionHas('error');

        $this->assertModelExists($keep);
        $this->assertModelMissing($first);
        $this->assertModelMissing($second);

        Event::assertDispatchedTimes(MediaDeleted::class, 2);
    }

    public function test_bulk_delete_json_reports_how_many_were_blocked(): void
    {
        $media = $this->createMedia();

        Cms::filter('media.deleting', fn () => false);

        $this->actingAs($this->admin())->deleteJson(route('admin.media.bulkDestroy'), ['ids' => [$media->id]])
            ->assertOk()
            ->assertExactJson(['success' => false, 'blocked' => 1])
            ->assertSessionHas('error');

        $this->assertModelExists($media);
    }

    /*
    |--------------------------------------------------------------------------
    | Disk and URLs
    |--------------------------------------------------------------------------
    */

    public function test_media_url_matches_the_disk_url_when_no_filter_is_registered(): void
    {
        $this->assertSame(Storage::disk('public')->url('a/b.jpg'), media_url('a/b.jpg'));
        $this->assertSame('', media_url(null));
        $this->assertSame('', media_url(''));
    }

    public function test_url_filter_rewrites_media_urls_for_helper_and_model(): void
    {
        Cms::filter('media.url', fn (string $url, string $path, string $disk) => "https://cdn.test/{$disk}/{$path}");

        $this->assertSame('https://cdn.test/public/a/b.jpg', media_url('a/b.jpg'));
        $this->assertSame('https://cdn.test/public/uploads/media/doc.pdf', $this->createMedia()->url());
    }

    public function test_url_filter_must_return_a_string(): void
    {
        Cms::filter('media.url', fn () => null);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('[media.url]');

        media_url('a/b.jpg');
    }

    public function test_media_model_url_uses_the_disk_stored_on_the_record(): void
    {
        Storage::fake('archive');

        $media = Media::create([
            'disk' => 'archive',
            'path' => 'x/y.pdf',
            'name' => 'y.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1,
        ]);

        $this->assertSame(Storage::disk('archive')->url('x/y.pdf'), $media->url());
    }

    public function test_disk_filter_changes_the_disk_used_for_uploads_and_urls(): void
    {
        Storage::fake('tenant');

        Cms::filter('media.disk', fn () => 'tenant');

        $this->assertSame('tenant', media_disk());

        $media = $this->storage()->store(UploadedFile::fake()->image('logo.jpg'), 'uploads/media');

        $this->assertSame('tenant', $media->disk);
        Storage::disk('tenant')->assertExists($media->path);
        Storage::disk('public')->assertMissing($media->path);
        $this->assertSame(Storage::disk('tenant')->url($media->path), media_url($media->path));
    }

    public function test_disk_filter_must_return_a_disk_name(): void
    {
        Cms::filter('media.disk', fn () => null);

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('[media.disk]');

        media_disk();
    }
}
