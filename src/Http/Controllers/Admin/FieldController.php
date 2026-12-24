<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Minio\Http\Controllers\Admin\Concerns\NestedFieldResponses;
use Minio\Http\Controllers\Controller;
use Minio\Models\Field;
use Minio\Models\FieldGroup;

/**
 * Manages the fields belonging to a FieldGroup (nested under it — there is
 * no standalone "fields" index, the list lives on the field group's edit
 * page).
 */
class FieldController extends Controller
{
    use NestedFieldResponses;

    public function create(Request $request, FieldGroup $fieldGroup): JsonResponse
    {
        return $this->nestedForm(__('field_groups.field.create'), $this->formFields(), ['type' => 'text', 'width' => 100]);
    }

    public function store(Request $request, FieldGroup $fieldGroup): RedirectResponse|JsonResponse
    {
        $data = $this->validated($request, $fieldGroup);

        $field = $fieldGroup->fieldRows()->create($data);

        if ($request->expectsJson()) {
            return $this->nestedSaved(__('field_groups.field.created'), $field, 201);
        }

        return redirect()
            ->route('admin.field-groups.edit', $fieldGroup)
            ->with('success', __('field_groups.field.created'));
    }

    public function edit(Request $request, FieldGroup $fieldGroup, Field $field): JsonResponse
    {
        abort_unless($field->field_group_id === $fieldGroup->id, 404);

        return $this->nestedForm(
            __('field_groups.field.edit'),
            $this->formFields(),
            $this->nestedValues($field, $this->formFields()),
        );
    }

    public function update(Request $request, FieldGroup $fieldGroup, Field $field): RedirectResponse|JsonResponse
    {
        abort_unless($field->field_group_id === $fieldGroup->id, 404);

        $data = $this->validated($request, $fieldGroup, $field);

        $field->update($data);

        if ($request->expectsJson()) {
            return $this->nestedSaved(__('field_groups.field.updated'), $field);
        }

        return redirect()
            ->route('admin.field-groups.edit', $fieldGroup)
            ->with('success', __('field_groups.field.updated'));
    }

    public function destroy(Request $request, FieldGroup $fieldGroup, Field $field): RedirectResponse|JsonResponse
    {
        abort_unless($field->field_group_id === $fieldGroup->id, 404);

        $field->delete();

        if ($request->expectsJson()) {
            return $this->nestedDeleted(__('field_groups.field.deleted'));
        }

        return redirect()
            ->route('admin.field-groups.edit', $fieldGroup)
            ->with('success', __('field_groups.field.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, FieldGroup $fieldGroup, ?Field $field = null): array
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('fields', 'name')
                    ->where('field_group_id', $fieldGroup->id)
                    ->ignore($field?->id),
            ],
            'label' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(Field::TYPES)],
            'placeholder' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'options' => ['nullable', 'string', 'max:2000'],
            'required' => ['boolean'],
            'translatable' => ['boolean'],
            'width' => ['nullable', 'integer', Rule::in([25, 33, 50, 75, 100])],
        ]);

        $data['required'] = $request->boolean('required');
        $data['translatable'] = $request->boolean('translatable');

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function formFields(): array
    {
        return [
            'name' => [
                'type' => 'text',
                'label' => 'field_groups.field.fields.name',
                'placeholder' => 'field_groups.field.placeholders.name',
                'description' => 'field_groups.field.descriptions.name',
                'width' => 50,
            ],

            'label' => [
                'type' => 'text',
                'label' => 'field_groups.field.fields.label',
                'placeholder' => 'field_groups.field.placeholders.label',
                'width' => 50,
            ],

            'type' => [
                'type' => 'select',
                'label' => 'field_groups.field.fields.type',
                'options' => collect(Field::TYPES)
                    ->mapWithKeys(fn (string $type) => [$type => "field_groups.field.types.{$type}"])
                    ->all(),
                'width' => 33,
            ],

            'width' => [
                'type' => 'select',
                'label' => 'field_groups.field.fields.width',
                'description' => 'field_groups.field.descriptions.width',
                'options' => [
                    100 => '100%',
                    75 => '75%',
                    50 => '50%',
                    33 => '33%',
                    25 => '25%',
                ],
                'default_value' => 100,
                'width' => 33,
            ],

            'required' => [
                'type' => 'toggle',
                'label' => 'field_groups.field.fields.required',
                'width' => 33,
            ],

            'translatable' => [
                'type' => 'toggle',
                'label' => 'field_groups.field.fields.translatable',
                'description' => 'field_groups.field.descriptions.translatable',
                'width' => 50,
            ],

            'placeholder' => [
                'type' => 'text',
                'label' => 'field_groups.field.fields.placeholder',
                'width' => 50,
            ],

            'description' => [
                'type' => 'textarea',
                'label' => 'field_groups.field.fields.description',
                'rows' => 2,
            ],

            'options' => [
                'type' => 'textarea',
                'label' => 'field_groups.field.fields.options',
                'placeholder' => 'field_groups.field.placeholders.options',
                'description' => 'field_groups.field.descriptions.options',
                'rows' => 4,
            ],
        ];
    }
}
