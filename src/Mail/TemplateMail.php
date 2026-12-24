<?php

namespace Minio\Mail;

use Minio\Models\EmailTemplate;
use Illuminate\Mail\Mailable;

/**
 * Sends an email built from a stored EmailTemplate, rendered with the
 * given variables and translated for the given locale.
 *
 *     Mail::to($user)->send(new TemplateMail(
 *         EmailTemplate::forKey('welcome'),
 *         ['name' => $user->name],
 *         $user->locale,
 *     ));
 */
class TemplateMail extends Mailable
{
    public function __construct(
        public EmailTemplate $template,
        public array $variables = [],
        ?string $locale = null,
    ) {
        $this->locale = $locale ?? app()->getLocale();
    }

    public function build(): TemplateMail
    {
        $rendered = $this->template->render($this->variables, $this->locale);

        return $this
            ->from(
                config('mail.from.address'),
                $rendered['from_name'] ?: config('mail.from.name')
            )
            ->subject($rendered['subject'])
            ->html($rendered['body']);
    }
}
