<?php

namespace Minio\Mail;

use Illuminate\Mail\Mailable;
use Minio\Models\Form;
use Minio\Models\FormField;
use Minio\Models\FormSubmission;

/**
 * Notification email sent after a form receives a new submission.
 */
class FormSubmissionMail extends Mailable
{
    public function __construct(
        public Form $form,
        public FormSubmission $submission,
    ) {
    }

    public function build(): FormSubmissionMail
    {
        $subject = $this->form->subject;
        $subject = $subject ?: __('forms.emails.subject', ['title' => $this->form->title]);

        return $this
            ->subject($subject)
            ->view('components.mail.form-submission');
    }
}