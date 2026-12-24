<?php

namespace Minio\Forms\Guards;

use Illuminate\Http\Request;
use Minio\Models\Form;

/**
 * A check a public form submission must pass before it is validated and
 * stored: honeypot, captcha, rate rules, IP block lists...
 *
 * Guards are listed in the `cms.forms.guards` config key and resolved from
 * the container, so they can take dependencies in their constructor.
 *
 * Return false to reject the submission as spam: the visitor still sees the
 * normal success message (so bots cannot learn what tripped them), nothing is
 * stored and no mail is sent. To show an error to a real visitor instead (a
 * failed captcha, say), throw an Illuminate\Validation\ValidationException.
 */
interface FormGuard
{
    public function passes(Request $request, Form $form): bool;
}
