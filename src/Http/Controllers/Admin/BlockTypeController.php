<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Minio\Models\BlockType;
use Minio\Services\Admin\AdminApiPresenter;

class BlockTypeController extends AdminController
{
    protected string $model = BlockType::class;

    protected string $title = 'block_types.title';

    protected string $routeName = 'admin.block-types';

    protected ?string $permissionBase = 'block_types';

    protected array $columns = [
        'name' => [
            'label' => 'block_types.fields.name',
            'searchable' => true,
            'sortable' => true,
        ],

        'key' => [
            'label' => 'block_types.fields.key',
            'searchable' => true,
            'sortable' => true,
        ],

        'created_at' => [
            'label' => 'block_types.fields.created_at',
            'type' => 'date',
            'sortable' => true,
        ],
    ];

    protected array $fields = [

        'name' => [
            'type' => 'text',
            'label' => 'block_types.fields.name',
            'placeholder' => 'block_types.placeholders.name',
            'width' => 50,
            'rules' => [
                'required',
                'string',
                'max:255',
            ],
        ],

        'key' => [
            'type' => 'text',
            'label' => 'block_types.fields.key',
            'placeholder' => 'block_types.placeholders.key',
            'description' => 'block_types.descriptions.key',
            'width' => 50,
            'rules' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
            ],
        ],

        'description' => [
            'type' => 'textarea',
            'label' => 'block_types.fields.description',
            'placeholder' => 'block_types.placeholders.description',
            'rows' => 3,
            'rules' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ],
    ];

    /**
     * The edit page also lists (and lets you manage) the fields belonging
     * to this block type, so it needs a dedicated view instead of the
     * generic admin.edit.
     */
    public function edit(int|string $id): JsonResponse
    {
        $item = $this->findModel($id);

        return $this->respondForm($item, [
            'nested' => app(AdminApiPresenter::class)->nestedRows('admin.block-types.fields', $item, $item->fieldRows),
            'fieldRows' => $item->fieldRows,
        ]);
    }

    /**
     * AdminController::store()/update() read $this->fields directly (they
     * don't go through viewData()), so the "key" uniqueness rule below
     * must be applied here too, or it would only ever be cosmetic
     * (display-only).
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->applyDynamicRules();

        return parent::store($request);
    }

    public function update(Request $request, int|string $id): RedirectResponse|JsonResponse
    {
        $this->applyDynamicRules((int) $id);

        return parent::update($request, $id);
    }

    protected function viewData(array $data = []): array
    {
        $item = $data['item'] ?? null;

        $this->applyDynamicRules($item?->id);

        return parent::viewData($data);
    }

    private function applyDynamicRules(?int $ignoreId = null): void
    {
        $this->fields['key']['rules'] = [
            'required',
            'string',
            'max:255',
            'alpha_dash',
            Rule::unique('block_types', 'key')->ignore($ignoreId),
        ];
    }
}
