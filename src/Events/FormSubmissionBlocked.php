<?php

namespace Minio\Events;

use Illuminate\Http\Request;
use Minio\Models\Form;

/**
 * Dispatched when a guard rejected a public form submission as spam. Useful
 * to log or count blocked attempts. `$guard` is the class name of the guard.
 */
class FormSubmissionBlocked extends CmsEvent
{
    public function __construct(
        public readonly Form $form,
        public readonly Request $request,
        public readonly string $guard,
    ) {}
}
