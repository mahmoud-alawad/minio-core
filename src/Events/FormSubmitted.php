<?php

namespace Minio\Events;

use Minio\Models\Form;
use Minio\Models\FormSubmission;

/**
 * Dispatched after a public form submission was stored. This is what the
 * notification mail listens to (Minio\Listeners\SendFormNotification), and
 * the right place to push the submission to a CRM, Slack, a webhook...
 *
 * It carries only models, so listeners can implement ShouldQueue.
 */
class FormSubmitted extends CmsEvent
{
    public function __construct(
        public readonly Form $form,
        public readonly FormSubmission $submission,
    ) {}
}
