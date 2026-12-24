<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Minio\Http\Controllers\Admin\Concerns\NestedFieldResponses;
use Minio\Http\Controllers\Controller;
use Minio\Models\BlockField;
use Minio\Models\BlockType;

/**
 * Manages the fields belonging to a BlockType (nested under it — there is
 * no standalone "fields" index, the list lives on the block type's edit
 * page). Mirrors FieldController.
 */
class BlockFieldController extends Controller
{
    use NestedFieldResponses;

    public function create(Request $request, BlockType $blockType): JsonResponse
    {
        return $this->nestedForm(__('block_types.field.create'), $this->formFields(), ['type' => 'text', 'width' => 100]);
    }

    public function store(Request $request, BlockType $blockType): RedirectResponse|JsonResponse
    {
        $data = $this->validated($request, $blockType);

        $field = $blockType->fieldRows()->create($data);

        if ($request->expectsJson()) {
            return $this->nestedSaved(__('block_types.field.created'), $field, 201);
        }

        return redirect()
            ->route('admin.block-types.edit', $blockType)
            ->with('success', __('block_types.field.created'));
    }

    public function edit(Request $request, BlockType $blockType, BlockField $field): JsonResponse
    {
        abort_unless($field->block_type_id === $blockType->id, 404);

        return $this->nestedForm(
            __('block_types.field.edit'),
            $this->formFields(),
            $this->nestedValues($field, $this->formFields()),
        );
    }

    public function update(Request $request, BlockType $blockType, BlockField $field): RedirectResponse|JsonResponse
    {
        abort_unless($field->block_type_id === $blockType->id, 404);

        $data = $this->validated($request, $blockType, $field);

        $field->update($data);

        if ($request->expectsJson()) {
            return $this->nestedSaved(__('block_types.field.updated'), $field);
        }

        return redirect()
            ->route('admin.block-types.edit', $blockType)
            ->with('success', __('block_types.field.updated'));
    }

    public function destroy(Request $request, BlockType $blockType, BlockField $field): RedirectResponse|JsonResponse
    {
        abort_unless($field->block_type_id === $blockType->id, 404);

        $field->delete();

        if ($request->expectsJson()) {
            return $this->nestedDeleted(__('block_types.field.deleted'));
        }

        return redirect()
            ->route('admin.block-types.edit', $blockType)
            ->with('success', __('block_types.field.deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, BlockType $blockType, ?BlockField $field = null): array
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('block_fields', 'name')
                    ->where('block_type_id', $blockType->id)
                    ->ignore($field?->id),
            ],
            'label' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(BlockField::TYPES)],
            'placeholder' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'options' => ['nullable', 'string', 'max:2000'],
            'required' => ['boolean'],
            'translatable' => ['boolean'],
            'width' => ['nullable', 'integer', Rule::in([25, 33, 50, 75, 100])],
        ]);

        $data['required'] = $request->boolean('required');
        $data['translatable'] = ! ($data['type'] === 'image') && $request->boolean('translatable');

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
                'label' => 'block_types.field.fields.name',
                'placeholder' => 'block_types.field.placeholders.name',
                'description' => 'block_types.field.descriptions.name',
                'width' => 50,
            ],

            'label' => [
                'type' => 'text',
                'label' => 'block_types.field.fields.label',
                'placeholder' => 'block_types.field.placeholders.label',
                'width' => 50,
            ],

            'type' => [
                'type' => 'select',
                'label' => 'block_types.field.fields.type',
                'options' => collect(BlockField::TYPES)
                    ->mapWithKeys(fn (string $type) => [$type => "block_types.field.types.{$type}"])
                    ->all(),
                'width' => 33,
            ],

            'width' => [
                'type' => 'select',
                'label' => 'block_types.field.fields.width',
                'description' => 'block_types.field.descriptions.width',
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
                'label' => 'block_types.field.fields.required',
                'width' => 33,
            ],

            'translatable' => [
                'type' => 'toggle',
                'label' => 'block_types.field.fields.translatable',
                'description' => 'block_types.field.descriptions.translatable',
                'width' => 50,
            ],

            'placeholder' => [
                'type' => 'text',
                'label' => 'block_types.field.fields.placeholder',
                'width' => 50,
            ],

            'description' => [
                'type' => 'textarea',
                'label' => 'block_types.field.fields.description',
                'rows' => 2,
            ],

            'options' => [
                'type' => 'textarea',
                'label' => 'block_types.field.fields.options',
                'placeholder' => 'block_types.field.placeholders.options',
                'description' => 'block_types.field.descriptions.options',
                'rows' => 4,
            ],
        ];
    }
}
