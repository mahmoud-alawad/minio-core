<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Minio\Models\Form;
use Minio\Models\FormField;
use Minio\Models\FormSubmission;
use Minio\Models\Role;
use Minio\Tests\Fixtures\User;
use Minio\Tests\TestCase;

class FormFileUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    private function form(): Form
    {
        $form = Form::create([
            'title' => 'Apply',
            'key' => 'apply',
            'status' => 'active',
        ]);

        FormField::create([
            'form_id' => $form->id,
            'name' => 'cv',
            'label' => 'CV',
            'type' => 'file',
            'required' => true,
        ]);

        return $form;
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();

        $user->roles()->attach(Role::create([
            'name' => ['en' => 'Super Admin'],
            'slug' => 'super-admin',
            'is_system' => true,
        ]));

        return $user;
    }

    public function test_allowed_file_is_stored_on_the_private_disk(): void
    {
        $form = $this->form();

        $this->post(route('forms.submit', $form), [
            'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $path = FormSubmission::firstOrFail()->data['cv'];

        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_active_content_uploads_are_rejected(): void
    {
        $form = $this->form();

        foreach ([
            UploadedFile::fake()->createWithContent('x.html', '<script>alert(1)</script>'),
            UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('x.php', '<?php echo 1;'),
        ] as $file) {
            $this->post(route('forms.submit', $form), ['cv' => $file])
                ->assertSessionHasErrors('cv');
        }

        $this->assertSame(0, FormSubmission::count());
    }

    public function test_upload_is_downloadable_only_with_permission(): void
    {
        $form = $this->form();

        $this->post(route('forms.submit', $form), [
            'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
        ]);

        $submission = FormSubmission::firstOrFail();
        $url = route('admin.forms.submissions.download', [$form, $submission, 'cv']);

        $this->get($url)->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
        $this->actingAs($this->superAdmin())->get($url)->assertOk()->assertDownload();
    }

    public function test_download_rejects_paths_outside_the_upload_directory(): void
    {
        $form = $this->form();
        $admin = $this->superAdmin();
        Storage::disk('local')->put('secret.txt', 'secret');

        foreach (['secret.txt', 'forms/../secret.txt', 'forms/apply/missing.pdf'] as $path) {
            $submission = FormSubmission::create(['form_id' => $form->id, 'data' => ['cv' => $path]]);

            $this->actingAs($admin)
                ->get(route('admin.forms.submissions.download', [$form, $submission, 'cv']))
                ->assertNotFound();
        }
    }

    public function test_telephone_fields_are_validated(): void
    {
        $form = $this->form();
        FormField::create(['form_id' => $form->id, 'name' => 'phone', 'label' => 'Phone', 'type' => 'tel']);

        $this->post(route('forms.submit', $form), [
            'cv' => UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'),
            'phone' => str_repeat('1', 256),
        ])->assertSessionHasErrors('phone');
    }

    public function test_download_rejects_non_file_fields(): void
    {
        $form = $this->form();

        $submission = FormSubmission::create([
            'form_id' => $form->id,
            'data' => ['cv' => 'forms/apply/x.pdf', 'other' => '../../.env'],
        ]);

        $this->actingAs($this->superAdmin())
            ->get(route('admin.forms.submissions.download', [$form, $submission, 'other']))
            ->assertNotFound();
    }
}
