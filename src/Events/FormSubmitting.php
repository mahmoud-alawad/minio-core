<?php

namespace Minio\Events;

use Illuminate\Http\Request;
use Minio\Models\Form;

/**
 * Dispatched when a public form submission passed the guards and validation,
 * just before it is stored. `$data` is the validated data (after the
 * "forms.data" filter) without uploaded files. Use it to log or count;
 * to change the data use the filter, to reject the submission use a guard
 * (see FormGuard). Listeners run synchronously, in the request.
 */
class FormSubmitting extends CmsEvent
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public readonly Form $form,
        public readonly Request $request,
        public readonly array $data,
    ) {}
}
