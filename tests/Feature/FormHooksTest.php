<?php

namespace Minio\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Validation\ValidationException;
use Minio\Events\FormSubmissionBlocked;
use Minio\Events\FormSubmitted;
use Minio\Events\FormSubmitting;
use Minio\Facades\Cms;
use Minio\Forms\Guards\FormGuard;
use Minio\Forms\Guards\HoneypotGuard;
use Minio\Mail\FormSubmissionMail;
use Minio\Models\Form;
use Minio\Models\FormField;
use Minio\Models\FormSubmission;
use Minio\Tests\TestCase;

class FormHooksTest extends TestCase
{
    use RefreshDatabase;

    private function form(?string $notify = 'a@example.com, b@example.com'): Form
    {
        $form = Form::create([
            'title' => 'Contact',
            'key' => 'contact',
            'status' => 'active',
            'notify_email' => $notify,
        ]);

        FormField::create([
            'form_id' => $form->id,
            'name' => 'email',
            'label' => 'Email',
            'type' => 'text',
            'required' => true,
        ]);

        return $form;
    }

    private function submit(Form $form, array $data = ['email' => 'x@example.com'])
    {
        return $this->post(route('forms.submit', $form), $data);
    }

    // ---- mail: sync / queue ------------------------------------------------

    public function test_mail_is_sent_synchronously_by_default(): void
    {
        Mail::fake();
        $form = $this->form();

        $this->submit($form)->assertSessionHasNoErrors();

        Mail::assertSent(FormSubmissionMail::class, fn ($m) => $m->hasTo('a@example.com') && $m->hasTo('b@example.com'));
        Mail::assertNothingQueued();
    }

    public function test_mail_can_be_queued_with_config(): void
    {
        Mail::fake();
        config(['cms.forms.queue' => true]);

        $this->submit($this->form())->assertSessionHasNoErrors();

        Mail::assertQueued(FormSubmissionMail::class);
        Mail::assertNotSent(FormSubmissionMail::class);
    }

    public function test_queued_mail_goes_on_the_queue_when_not_faked(): void
    {
        Queue::fake();
        config(['cms.forms.queue' => true]);

        $this->submit($this->form())->assertSessionHasNoErrors();

        Queue::assertPushed(SendQueuedMailable::class);
    }

    public function test_notification_can_be_turned_off(): void
    {
        Mail::fake();
        config(['cms.forms.notify' => false]);

        $this->submit($this->form())->assertSessionHasNoErrors();

        Mail::assertNothingSent();
        Mail::assertNothingQueued();
        $this->assertSame(1, FormSubmission::count());
    }

    public function test_form_without_notify_email_sends_nothing(): void
    {
        Mail::fake();

        $this->submit($this->form(null))->assertSessionHasNoErrors();

        Mail::assertNothingSent();
    }

    public function test_failing_mailer_does_not_break_the_submission(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('smtp down'));
        $form = $this->form();

        $this->submit($form)->assertSessionHasNoErrors()->assertSessionHas("forms.succeeded.{$form->id}");

        $this->assertSame(1, FormSubmission::count());
    }

    public function test_recipients_filter_changes_the_addresses(): void
    {
        Mail::fake();
        Cms::filter('forms.recipients', fn (array $to) => [...$to, 'ops@example.com']);

        $this->submit($this->form('a@example.com'));

        Mail::assertSent(FormSubmissionMail::class, fn ($m) => $m->hasTo('ops@example.com') && $m->hasTo('a@example.com'));
    }

    public function test_recipients_filter_must_return_an_array(): void
    {
        Mail::fake();
        Cms::filter('forms.recipients', fn () => 'nope');
        $this->withoutExceptionHandling();

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('forms.recipients');

        $this->submit($this->form());
    }

    // ---- guards ------------------------------------------------------------

    public function test_honeypot_is_the_default_guard_and_fakes_success(): void
    {
        Mail::fake();
        Event::fake([FormSubmissionBlocked::class, FormSubmitted::class]);
        $form = $this->form();

        $this->assertSame([HoneypotGuard::class], config('cms.forms.guards'));

        $this->submit($form, ['email' => 'x@example.com', 'website' => 'http://spam'])
            ->assertSessionHas("forms.succeeded.{$form->id}");

        $this->assertSame(0, FormSubmission::count());
        Mail::assertNothingSent();
        Event::assertDispatched(FormSubmissionBlocked::class, fn ($e) => $e->guard === HoneypotGuard::class);
        Event::assertNotDispatched(FormSubmitted::class);
    }

    public function test_custom_guard_can_reject(): void
    {
        config(['cms.forms.guards' => [HoneypotGuard::class, RejectAllGuard::class]]);
        Event::fake([FormSubmissionBlocked::class]);
        $form = $this->form();

        $this->submit($form)->assertSessionHas("forms.succeeded.{$form->id}");

        $this->assertSame(0, FormSubmission::count());
        Event::assertDispatched(FormSubmissionBlocked::class, fn ($e) => $e->guard === RejectAllGuard::class);
    }

    public function test_guard_can_show_an_error_by_throwing(): void
    {
        config(['cms.forms.guards' => [CaptchaFailsGuard::class]]);

        $this->submit($this->form())->assertSessionHasErrors('captcha');

        $this->assertSame(0, FormSubmission::count());
    }

    public function test_removing_all_guards_disables_the_honeypot(): void
    {
        config(['cms.forms.guards' => []]);

        $this->submit($this->form(null), ['email' => 'x@example.com', 'website' => 'x']);

        $this->assertSame(1, FormSubmission::count());
    }

    public function test_guard_must_implement_the_interface(): void
    {
        config(['cms.forms.guards' => [\stdClass::class]]);
        $this->withoutExceptionHandling();

        $this->expectException(\UnexpectedValueException::class);

        $this->submit($this->form());
    }

    // ---- filters and events ------------------------------------------------

    public function test_rules_filter_adds_validation(): void
    {
        Cms::filter('forms.rules', function (array $rules) {
            $rules['email'][] = 'ends_with:@example.com';

            return $rules;
        });
        $form = $this->form(null);

        $this->submit($form, ['email' => 'x@other.org'])->assertSessionHasErrors('email');
        $this->assertSame(0, FormSubmission::count());

        $this->submit($form, ['email' => 'x@example.com'])->assertSessionHasNoErrors();
        $this->assertSame(1, FormSubmission::count());
    }

    public function test_data_filter_changes_what_is_stored(): void
    {
        Cms::filter('forms.data', fn (array $d) => [...$d, 'source' => 'landing']);

        $this->submit($this->form(null));

        $this->assertSame('landing', FormSubmission::firstOrFail()->data['source']);
    }

    public function test_data_filter_must_return_an_array(): void
    {
        Cms::filter('forms.data', fn () => null);
        $this->withoutExceptionHandling();

        $this->expectException(\UnexpectedValueException::class);

        $this->submit($this->form(null));
    }

    public function test_submitting_and_submitted_events(): void
    {
        Event::fake([FormSubmitting::class, FormSubmitted::class]);
        $form = $this->form(null);

        $this->submit($form);

        Event::assertDispatched(FormSubmitting::class, fn ($e) => $e->form->is($form) && $e->data === ['email' => 'x@example.com']);
        Event::assertDispatched(FormSubmitted::class, fn ($e) => $e->form->is($form) && $e->submission->exists);
    }

    public function test_invalid_submission_dispatches_nothing(): void
    {
        Event::fake([FormSubmitting::class, FormSubmitted::class]);

        $this->submit($this->form(null), ['email' => ''])->assertSessionHasErrors('email');

        Event::assertNotDispatched(FormSubmitting::class);
        Event::assertNotDispatched(FormSubmitted::class);
    }
}

class RejectAllGuard implements FormGuard
{
    public function passes(Request $request, Form $form): bool
    {
        return false;
    }
}

class CaptchaFailsGuard implements FormGuard
{
    public function passes(Request $request, Form $form): bool
    {
        throw ValidationException::withMessages(['captcha' => 'Wrong captcha']);
    }
}
