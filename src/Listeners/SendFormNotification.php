<?php

namespace Minio\Listeners;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Minio\Events\FormSubmitted;
use Minio\Facades\Cms;
use Minio\Mail\FormSubmissionMail;
use Throwable;
use UnexpectedValueException;

/**
 * Emails the form's "notify_email" addresses when a submission arrives.
 *
 * Registered by the package unless `cms.forms.notify` is false. By default
 * the mail is sent synchronously, during the visitor's request; set
 * `cms.forms.queue` to true (CMS_FORMS_MAIL_QUEUE) to put it on the queue,
 * which needs a running queue worker. The addresses go through the
 * "forms.recipients" filter.
 */
class SendFormNotification
{
    public function handle(FormSubmitted $event): void
    {
        if (! config('cms.forms.notify', true)) {
            return;
        }

        $form = $event->form;

        $addresses = array_values(array_unique(array_filter(
            array_map('trim', explode(',', (string) $form->notify_email)),
        )));

        $addresses = Cms::applyFilters('forms.recipients', $addresses, $form, $event->submission);

        if (! is_array($addresses)) {
            throw new UnexpectedValueException('The [forms.recipients] filter must return an array of email addresses.');
        }

        if ($addresses === []) {
            return;
        }

        $mail = new FormSubmissionMail($form, $event->submission);

        if (config('cms.forms.queue')) {
            Mail::to($addresses)->queue($mail);

            return;
        }

        try {
            Mail::to($addresses)->send($mail);
        } catch (Throwable $e) {
            Log::error('Form notification mail failed', [
                'form' => $form->getKey(),
                'submission' => $event->submission->getKey(),
                'error' => $e->getMessage(),
            ]);
            report($e);
        }
    }
}
