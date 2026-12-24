<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Minio\Http\Controllers\Admin\Concerns\NestedFieldResponses;
use Minio\Http\Controllers\Controller;
use Minio\Models\Form;
use Minio\Models\FormField;

/**
 * Manages the fields belonging to a Form (nested under it — there is no
 * standalone "fields" index, the list lives on the form's edit page).
 */
class FormFieldController extends Controller
{
    use NestedFieldResponses;

    public function create(Request $request, Form $form): JsonResponse
    {
        return $this->nestedForm(__('forms.field.create'), $this->withConditionOptions($form), ['type' => 'text', 'width' => 100]);
    }

    public function store(Request $request, Form $form): JsonResponse|RedirectResponse
    {
        $data = $this->validated($request, $form);

        $field = $form->fieldRows()->create($data);

        if ($request->expectsJson()) {
            return $this->nestedSaved(__('forms.field.created'), $field, 201);
        }

        return redirect()
            ->route('admin.forms.edit', $form)
            ->with('success', __('forms.field.created'));
    }

    public function edit(Request $request, Form $form, FormField $field): JsonResponse
    {
        abort_unless($field->form_id === $form->id, 404);

        return $this->nestedForm(
            __('forms.field.edit'),
            $this->withConditionOptions($form, $field),
            $this->nestedValues($field, static::formFields()),
        );
    }

    public function update(Request $request, Form $form, FormField $field): JsonResponse|RedirectResponse
    {
        abort_unless($field->form_id === $form->id, 404);

        $data = $this->validated($request, $form, $field);

        $field->update($data);

        if ($request->expectsJson()) {
            return $this->nestedSaved(__('forms.field.updated'), $field);
        }

        return redirect()
            ->route('admin.forms.edit', $form)
            ->with('success', __('forms.field.updated'));
    }

    public function destroy(Request $request, Form $form, FormField $field): RedirectResponse|JsonResponse
    {
        abort_unless($field->form_id === $form->id, 404);

        $field->delete();

        if ($request->expectsJson()) {
            return $this->nestedDeleted(__('forms.field.deleted'));
        }

        return redirect()
            ->route('admin.forms.edit', $form)
            ->with('success', __('forms.field.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Form $form, ?FormField $field = null): array
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('form_fields', 'name')
                    ->where('form_id', $form->id)
                    ->ignore($field?->id),
            ],
            'label' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(FormField::TYPES)],
            'class' => ['nullable', 'string', 'max:255'],
            'placeholder' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'options' => ['nullable', 'string', 'max:2000'],
            'required' => ['boolean'],
            'width' => ['nullable', 'integer', Rule::in([25, 33, 50, 75, 100])],
            'conditions' => ['nullable', 'array'],
            'conditions.*.field' => ['nullable', 'string', 'max:255'],
            'conditions.*.operator' => [
                'nullable',
                'string',
                Rule::in(['==', '!=', 'empty', 'not_empty', 'contains']),
            ],
            'conditions.*.value' => ['nullable', 'string', 'max:255'],
        ]);

        $data['required'] = $request->boolean('required');

        $data['conditions'] = $this->normalizeConditions($request->input('conditions'));

        return $data;
    }

    /**
     * Drops blank rows so an untouched builder never stores junk JSON.
     */
    private function normalizeConditions(mixed $conditions): ?array
    {
        $rows = is_array($conditions) ? $conditions : [];

        $rows = array_values(array_filter($rows, fn ($row) => is_array($row)
            && ! empty(trim((string) ($row['field'] ?? '')))));

        if ($rows === []) {
            return null;
        }

        return $rows;
    }

    /**
     * The names of the other fields in the form, used to build the
     * "show this field only when…" selector in the conditions builder.
     *
     * @return array<string, string>
     */
    public static function availableFieldOptions(Form $form, ?FormField $exclude = null): array
    {
        return $form->fieldRows()
            ->when($exclude !== null, fn ($query) => $query->whereKeyNot($exclude->getKey()))
            ->orderBy('sort_order')
            ->get()
            ->mapWithKeys(fn (FormField $row) => [$row->name => $row->label])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public static function formFields(): array
    {
        return [
            'name' => [
                'type' => 'text',
                'label' => 'forms.field.fields.name',
                'placeholder' => 'forms.field.placeholders.name',
                'description' => 'forms.field.descriptions.name',
                'width' => 50,
                'tab' => 'details',
            ],

            'label' => [
                'type' => 'text',
                'label' => 'forms.field.fields.label',
                'placeholder' => 'forms.field.placeholders.label',
                'width' => 50,
                'tab' => 'details',
            ],

            'type' => [
                'type' => 'select',
                'label' => 'forms.field.fields.type',
                'options' => collect(FormField::TYPES)
                    ->mapWithKeys(fn (string $type) => [$type => "forms.field.types.{$type}"])
                    ->all(),
                'default_value' => 'text',
                'width' => 33,
                'tab' => 'details',
            ],

            'width' => [
                'type' => 'select',
                'label' => 'forms.field.fields.width',
                'description' => 'forms.field.descriptions.width',
                'options' => [
                    100 => '100%',
                    75 => '75%',
                    50 => '50%',
                    33 => '33%',
                    25 => '25%',
                ],
                'default_value' => 100,
                'width' => 33,
                'tab' => 'settings',
            ],

            'required' => [
                'type' => 'toggle',
                'label' => 'forms.field.fields.required',
                'width' => 33,
                'tab' => 'settings',
                'show_for' => [
                    'text', 'textarea', 'number', 'email', 'url', 'tel', 'date',
                    'select', 'radio', 'checkbox', 'consent', 'file',
                ],
            ],

            'placeholder' => [
                'type' => 'text',
                'label' => 'forms.field.fields.placeholder',
                'description' => 'forms.field.descriptions.placeholder',
                'width' => 50,
                'tab' => 'settings',
                'show_for' => [
                    'text', 'textarea', 'number', 'email', 'url', 'tel', 'date',
                    'select',
                ],
            ],

            'class' => [
                'type' => 'text',
                'label' => 'forms.field.fields.class',
                'description' => 'forms.field.descriptions.class',
                'width' => 50,
                'tab' => 'settings',
            ],

            'conditions' => [
                'type' => 'conditions',
                'label' => 'forms.field.fields.conditions',
                'description' => 'forms.field.descriptions.conditions',
                'tab' => 'settings',
            ],

            'description' => [
                'type' => 'textarea',
                'label' => 'forms.field.fields.description',
                'rows' => 2,
                'tab' => 'details',
                'show_for' => [
                    'text', 'textarea', 'number', 'email', 'url', 'tel', 'date',
                    'select', 'radio', 'checkbox', 'file',
                ],
            ],

            'options' => [
                'type' => 'textarea',
                'label' => 'forms.field.fields.options',
                'placeholder' => 'forms.field.placeholders.options',
                'description' => 'forms.field.descriptions.options',
                'rows' => 4,
                'tab' => 'settings',
                'show_for' => ['select', 'radio', 'checkbox'],
            ],
        ];
    }

    /**
     * The form field definitions, with the sibling fields the conditions
     * builder can refer to.
     *
     * @return array<string, array<string, mixed>>
     */
    private function withConditionOptions(Form $form, ?FormField $field = null): array
    {
        $fields = static::formFields();
        $fields['conditions']['field_options'] = static::availableFieldOptions($form, $field);

        return $fields;
    }
}
