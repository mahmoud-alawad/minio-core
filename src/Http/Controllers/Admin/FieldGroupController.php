<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Minio\Models\FieldGroup;
use Minio\Models\Page;
use Minio\Services\Admin\AdminApiPresenter;

class FieldGroupController extends AdminController
{
    protected string $model = FieldGroup::class;

    protected string $title = 'field_groups.title';

    protected string $routeName = 'admin.field-groups';

    protected ?string $permissionBase = 'field_groups';

    protected array $columns = [
        'title' => [
            'label' => 'field_groups.fields.title',
            'searchable' => true,
            'sortable' => true,
        ],

        'key' => [
            'label' => 'field_groups.fields.key',
            'searchable' => true,
            'sortable' => true,
        ],

        'location_type' => [
            'label' => 'field_groups.fields.location_type',
            'sortable' => true,
        ],

        'created_at' => [
            'label' => 'field_groups.fields.created_at',
            'type' => 'date',
            'sortable' => true,
        ],
    ];

    protected array $fields = [

        'title' => [
            'type' => 'text',
            'label' => 'field_groups.fields.title',
            'placeholder' => 'field_groups.placeholders.title',
            'width' => 50,
            'rules' => [
                'required',
                'string',
                'max:255',
            ],
        ],

        'key' => [
            'type' => 'text',
            'label' => 'field_groups.fields.key',
            'placeholder' => 'field_groups.placeholders.key',
            'description' => 'field_groups.descriptions.key',
            'width' => 50,
            'rules' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
            ],
        ],

        'model' => [
            'type' => 'select',
            'label' => 'field_groups.fields.model',
            'options' => [
                Page::class => 'field_groups.models.pages',
            ],
            'default_value' => Page::class,
            'width' => 50,
            'rules' => [
                'required',
                'string',
            ],
        ],

        'location_type' => [
            'type' => 'select',
            'label' => 'field_groups.fields.location_type',
            'options' => [
                'all' => 'field_groups.location.all',
                'record' => 'field_groups.location.record',
            ],
            'default_value' => 'all',
            'width' => 50,
            'rules' => [
                'required',
                'string',
            ],
        ],

        'location_id' => [
            'type' => 'select',
            'label' => 'field_groups.fields.location_id',
            'description' => 'field_groups.descriptions.location_id',
            'options' => [],
            'rules' => [
                'nullable',
                'integer',
                'exists:pages,id',
            ],
        ],

        'description' => [
            'type' => 'textarea',
            'label' => 'field_groups.fields.description',
            'placeholder' => 'field_groups.placeholders.description',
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
     * to this group, so it needs a dedicated view instead of the generic
     * admin.edit.
     */
    public function edit(int|string $id): JsonResponse
    {
        $item = $this->findModel($id);

        return $this->respondForm($item, [
            'nested' => app(AdminApiPresenter::class)->nestedRows('admin.field-groups.fields', $item, $item->fieldRows),
            'fieldRows' => $item->fieldRows,
        ]);
    }

    /**
     * AdminController::store()/update() read $this->fields directly (they
     * don't go through viewData()), so the dynamic rules below must be
     * applied here too, not only in viewData(), or "key" uniqueness and
     * the enum checks would only ever be cosmetic (display-only).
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
        $this->fields['location_id']['options'] = $this->pageOptions();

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
            Rule::unique('field_groups', 'key')->ignore($ignoreId),
        ];

        $this->fields['model']['rules'] = [
            'required',
            'string',
            Rule::in([Page::class]),
        ];

        $this->fields['location_type']['rules'] = [
            'required',
            'string',
            Rule::in(['all', 'record']),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function pageOptions(): array
    {
        $locale = $this->currentLocale();

        return Page::query()
            ->get()
            ->mapWithKeys(fn (Page $page) => [
                $page->id => $page->getTranslation('title', $locale) ?? "#{$page->id}",
            ])
            ->all();
    }
}
