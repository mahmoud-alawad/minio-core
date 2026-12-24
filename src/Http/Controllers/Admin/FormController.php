<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Minio\Models\Form;
use Minio\Models\FormField;
use Minio\Services\Admin\AdminApiPresenter;

class FormController extends AdminController
{
    protected string $model = Form::class;

    protected string $title = 'forms.title';

    protected string $routeName = 'admin.forms';

    protected ?string $permissionBase = 'forms';

    protected array $columns = [
        'title' => [
            'label' => 'forms.fields.title',
            'searchable' => true,
            'sortable' => true,
        ],

        'key' => [
            'label' => 'forms.fields.key',
            'searchable' => true,
            'sortable' => true,
        ],

        'status' => [
            'label' => 'forms.fields.status',
            'sortable' => true,
        ],

        'submissions_count' => [
            'label' => 'forms.fields.submissions',
            'sortable' => false,
        ],

        'created_at' => [
            'label' => 'forms.fields.created_at',
            'type' => 'date',
            'sortable' => true,
        ],
    ];

    /**
     * Fields typed into the create screen, created together with the form.
     *
     * @var array<int, array<string, mixed>>
     */
    private array $pendingFieldRows = [];

    protected array $fields = [
        'title' => [
            'type' => 'text',
            'label' => 'forms.fields.title',
            'placeholder' => 'forms.placeholders.title',
            'tab' => 'admin.tabs.content',
            'width' => 50,
            'rules' => [
                'required',
                'string',
                'max:255',
            ],
        ],

        'key' => [
            'type' => 'text',
            'label' => 'forms.fields.key',
            'placeholder' => 'forms.placeholders.key',
            'description' => 'forms.descriptions.key',
            'tab' => 'admin.tabs.content',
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
            'label' => 'forms.fields.description',
            'placeholder' => 'forms.placeholders.description',
            'tab' => 'admin.tabs.content',
            'rows' => 3,
            'rules' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ],

        'success_message' => [
            'type' => 'text',
            'label' => 'forms.fields.success_message',
            'placeholder' => 'forms.placeholders.success_message',
            'description' => 'forms.descriptions.success_message',
            'tab' => 'admin.tabs.content',
            'width' => 50,
            'rules' => [
                'nullable',
                'string',
                'max:500',
            ],
        ],

        'notify_email' => [
            'type' => 'text',
            'label' => 'forms.fields.notify_email',
            'placeholder' => 'forms.placeholders.notify_email',
            'description' => 'forms.descriptions.notify_email',
            'tab' => 'admin.tabs.content',
            'width' => 50,
            'rules' => [
                'nullable',
                'string',
                'max:500',
            ],
        ],

        'subject' => [
            'type' => 'text',
            'label' => 'forms.fields.subject',
            'placeholder' => 'forms.placeholders.subject',
            'description' => 'forms.descriptions.subject',
            'tab' => 'admin.tabs.content',
            'width' => 50,
            'rules' => [
                'nullable',
                'string',
                'max:255',
            ],
        ],

        'status' => [
            'type' => 'toggle',
            'label' => 'forms.fields.status',
            'description' => 'forms.descriptions.status',
            'checked_value' => 'active',
            'unchecked_value' => 'draft',
            'default_value' => 'draft',
            'tab' => 'admin.tabs.content',
            'width' => 50,
            'rules' => [
                'required',
                'string',
            ],
        ],

        'form_fields' => [
            'type' => 'repeater',
            'ui' => 'form_builder',
            'label' => 'forms.builder.title',
            'description' => 'forms.builder.hint',
            'tab' => 'admin.tabs.content',
            'subfields' => [
                'label' => [
                    'type' => 'text',
                    'label' => 'forms.field.fields.label',
                    'rules' => ['required', 'string', 'max:255'],
                ],
                'name' => [
                    'type' => 'text',
                    'label' => 'forms.field.fields.name',
                    'rules' => ['nullable', 'string', 'max:255', 'regex:/^[a-z][a-z0-9_]*$/'],
                ],
                'type' => [
                    'type' => 'select',
                    'label' => 'forms.field.fields.type',
                    'options' => [],
                    'rules' => ['required', 'string'],
                ],
                'required' => [
                    'type' => 'checkbox',
                    'label' => 'forms.field.fields.required',
                    'rules' => ['nullable'],
                ],
                'width' => [
                    'type' => 'select',
                    'label' => 'forms.field.fields.width',
                    'options' => [],
                    'rules' => ['nullable', 'integer'],
                ],
                'placeholder' => [
                    'type' => 'text',
                    'label' => 'forms.field.fields.placeholder',
                    'rules' => ['nullable', 'string', 'max:255'],
                ],
                'options' => [
                    'type' => 'textarea',
                    'label' => 'forms.field.fields.options',
                    'rules' => ['nullable', 'string', 'max:2000'],
                ],
            ],
            'rules' => ['nullable', 'array'],
        ],
    ];

    public function index(Request $request): JsonResponse
    {
        $query = $this->scopeIndexQuery(Form::withCount('submissions'));

        if ($search = $request->input('search')) {
            $query->where(function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('key', 'like', "%{$search}%");
            });
        }

        $sort = $request->input('sort', 'created_at');
        $direction = $request->input('direction', 'desc');

        $columns = $this->resolvedColumns();

        if (
            $sort &&
            \array_key_exists($sort, $columns) &&
            ($columns[$sort]['sortable'] ?? false)
        ) {
            $query->orderBy($sort, $direction === 'desc' ? 'desc' : 'asc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $items = $query->paginate($this->perPage())->withQueryString();

        return $this->respondIndex($items, [
            'search' => $search,
            'sort' => $sort,
            'direction' => $direction,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->applyDynamicRules();
        $this->fillBuilderOptions();

        return DB::transaction(function () use ($request) {
            $response = parent::store($request);

            $this->createPendingFields($response);

            return $response;
        });
    }

    public function update(Request $request, int|string $id): RedirectResponse|JsonResponse
    {
        unset($this->fields['form_fields']);

        $this->applyDynamicRules((int) $id);

        return parent::update($request, $id);
    }

    /**
     * Pulls the typed-in field rows out of the form data (they are not a
     * column of the forms table) and keeps them for after the insert.
     */
    protected function beforeSave(array $data, ?Model $existing): array
    {
        $rows = Arr::pull($data, 'form_fields');

        $this->pendingFieldRows = $existing === null && is_array($rows) ? array_values($rows) : [];

        return $data;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function normalizedFieldRows(): array
    {
        $used = [];
        $rows = [];

        foreach ($this->pendingFieldRows as $index => $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $name = $name !== '' ? $name : Str::snake(Str::ascii((string) ($row['label'] ?? '')));
            $name = preg_replace('/[^a-z0-9_]/', '', $name) ?: 'field';
            $name = preg_match('/^[a-z]/', $name) ? $name : "field_{$name}";

            if (in_array($name, $used, true)) {
                throw ValidationException::withMessages([
                    "form_fields.{$index}.name" => __('forms.builder.duplicate_name'),
                ]);
            }

            $used[] = $name;

            $type = (string) ($row['type'] ?? 'text');
            $width = (int) ($row['width'] ?? 100);

            $rows[] = [
                'name' => $name,
                'label' => (string) $row['label'],
                'type' => in_array($type, FormField::TYPES, true) ? $type : 'text',
                'placeholder' => $this->nullIfBlank($row['placeholder'] ?? null),
                'options' => $this->nullIfBlank($row['options'] ?? null),
                'required' => filter_var($row['required'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'width' => in_array($width, [25, 33, 50, 75, 100], true) ? $width : 100,
                'sort_order' => $index + 1,
            ];
        }

        return $rows;
    }

    private function nullIfBlank(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function createPendingFields(RedirectResponse|JsonResponse $response): void
    {
        if ($this->pendingFieldRows === []) {
            return;
        }

        $id = $response instanceof JsonResponse
            ? ($response->getData(true)['id'] ?? null)
            : null;

        $form = $id !== null ? Form::find($id) : Form::latest('id')->first();

        foreach ($this->normalizedFieldRows() as $row) {
            $form->fieldRows()->create($row);
        }
    }

    /**
     * Fills the type and width choices of the create screen's field builder.
     */
    private function fillBuilderOptions(): void
    {
        $this->fields['form_fields']['subfields']['type']['options'] = collect(FormField::TYPES)
            ->mapWithKeys(fn (string $type) => [$type => "forms.field.types.{$type}"])
            ->all();

        $this->fields['form_fields']['subfields']['width']['options'] = [
            100 => '100%',
            75 => '75%',
            50 => '50%',
            33 => '33%',
            25 => '25%',
        ];
    }

    /**
     * The edit page also lists (and lets you manage) the fields belonging
     * to this form, so it needs a dedicated view instead of the generic
     * admin.edit.
     */
    public function edit(int|string $id): JsonResponse
    {
        $item = $this->findModel($id);

        return $this->respondForm($item, [
            'nested' => app(AdminApiPresenter::class)->nestedRows('admin.forms.fields', $item, $item->fieldRows),
            'fieldRows' => $item->fieldRows,
            'createFields' => FormFieldController::formFields(),
            'fieldOptions' => FormFieldController::availableFieldOptions($item),
        ]);
    }

    protected function viewData(array $data = []): array
    {
        $item = $data['item'] ?? null;

        $this->applyDynamicRules($item?->id);
        $this->fillBuilderOptions();

        if ($item !== null) {
            unset($this->fields['form_fields']);
        }

        return parent::viewData($data);
    }

    private function applyDynamicRules(?int $ignoreId = null): void
    {
        $this->fields['key']['rules'] = [
            'required',
            'string',
            'max:255',
            'alpha_dash',
            Rule::unique('forms', 'key')->ignore($ignoreId),
        ];

        $this->fields['status']['rules'] = [
            'required',
            'string',
            Rule::in(Form::STATUSES),
        ];
    }
}
