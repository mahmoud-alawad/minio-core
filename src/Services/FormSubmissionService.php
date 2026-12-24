<?php

namespace Minio\Services;

use Illuminate\Http\Request;
use Minio\Events\FormSubmissionBlocked;
use Minio\Events\FormSubmitted;
use Minio\Events\FormSubmitting;
use Minio\Facades\Cms;
use Minio\Forms\Guards\FormGuard;
use Minio\Models\Form;
use Minio\Models\FormField;
use Minio\Models\FormSubmission;
use UnexpectedValueException;

/**
 * Validates and persists a public form submission.
 *
 * Extension points (see docs/EXTENDING.md):
 *
 *   Config   cms.forms.guards
 *   Filters  forms.rules, forms.data, forms.recipients
 *   Events   FormSubmissionBlocked, FormSubmitting, FormSubmitted
 */
class FormSubmissionService
{
    /**
     * Build the validation rules map for the form's fields, keyed by name.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(Form $form): array
    {
        $rules = $form->fieldRows
            ->mapWithKeys(fn (FormField $field) => [$field->name => $field->validationRules()])
            ->all();

        $rules = Cms::applyFilters('forms.rules', $rules, $form);

        if (! is_array($rules)) {
            throw new UnexpectedValueException('The [forms.rules] filter must return an array of validation rules.');
        }

        return $rules;
    }

    /**
     * Runs the configured guards. Returns the class name of the first one
     * that rejects the submission, or null when all of them pass.
     */
    public function blockedBy(Request $request, Form $form): ?string
    {
        foreach ((array) config('cms.forms.guards', []) as $guard) {
            $instance = is_string($guard) ? app($guard) : $guard;

            if (! $instance instanceof FormGuard) {
                throw new UnexpectedValueException('Form guards must implement '.FormGuard::class.'.');
            }

            if (! $instance->passes($request, $form)) {
                $name = $instance::class;

                FormSubmissionBlocked::dispatch($form, $request, $name);

                return $name;
            }
        }

        return null;
    }

    public function validate(Request $request, Form $form): array
    {
        return $request->validate($this->rules($form));
    }

    public function store(Request $request, Form $form): FormSubmission
    {
        $data = $this->validate($request, $form);

        $data = Cms::applyFilters('forms.data', $data, $form, $request);

        if (! is_array($data)) {
            throw new UnexpectedValueException('The [forms.data] filter must return an array.');
        }

        FormSubmitting::dispatch($form, $request, $data);

        foreach ($form->fieldRows as $field) {
            if ($field->type !== 'file') {
                continue;
            }

            if ($file = $request->file($field->name)) {
                $path = $file->store('forms/'.$form->key, form_upload_disk());

                if ($path !== false) {
                    $data[$field->name] = $path;
                }
            }
        }

        $submission = new FormSubmission([
            'form_id' => $form->getKey(),
            'data' => $data,
            'ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->header('User-Agent'), 0, 255),
            'referer' => $request->headers->get('referer'),
        ]);
        $submission->save();

        FormSubmitted::dispatch($form, $submission);

        return $submission;
    }
}