<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use Minio\Models\Redirect;

class RedirectController extends AdminController
{
    protected string $model = Redirect::class;

    protected string $title = 'redirects.title';

    protected string $routeName = 'admin.redirects';

    protected ?string $permissionBase = 'redirects';

    protected array $columns = [
        'from_path' => ['label' => 'redirects.fields.from_path', 'searchable' => true, 'sortable' => true],
        'to_path' => ['label' => 'redirects.fields.to_path', 'searchable' => true],
        'status_code' => ['label' => 'redirects.fields.status_code', 'sortable' => true],
        'hits' => ['label' => 'redirects.fields.hits', 'sortable' => true],
        'is_automatic' => ['label' => 'redirects.fields.is_automatic', 'type' => 'boolean', 'filterable' => true, 'filter' => ['type' => 'boolean']],
        'is_active' => ['label' => 'redirects.fields.is_active', 'type' => 'boolean', 'sortable' => true, 'filterable' => true, 'filter' => ['type' => 'boolean']],
    ];

    protected array $fields = [
        'from_path' => [
            'type' => 'text',
            'label' => 'redirects.fields.from_path',
            'placeholder' => '/old-page',
            'rules' => ['required', 'string', 'max:255'],
            'width' => 50,
        ],

        'to_path' => [
            'type' => 'text',
            'label' => 'redirects.fields.to_path',
            'placeholder' => '/new-page',
            'rules' => ['required', 'string', 'max:2048'],
            'width' => 50,
        ],

        'status_code' => [
            'type' => 'select',
            'label' => 'redirects.fields.status_code',
            'options' => [301 => '301', 302 => '302', 307 => '307', 308 => '308'],
            'default_value' => 301,
            'rules' => ['required', 'in:301,302,307,308'],
            'width' => 50,
        ],

        'is_active' => [
            'type' => 'toggle',
            'label' => 'redirects.fields.is_active',
            'default' => true,
            'rules' => ['boolean'],
            'width' => 50,
        ],
    ];

    protected function beforeSave(array $data, ?Model $existing): array
    {
        $data = parent::beforeSave($data, $existing);

        $data['from_path'] = Redirect::normalizePath((string) ($data['from_path'] ?? ''));

        if (! preg_match('#^https?://#i', (string) ($data['to_path'] ?? ''))) {
            $data['to_path'] = Redirect::normalizePath((string) ($data['to_path'] ?? ''));
        }

        $existingId = $existing?->getKey();

        if (Redirect::where('from_path', $data['from_path'])->when($existingId, fn ($q) => $q->whereKeyNot($existingId))->exists()) {
            throw ValidationException::withMessages(['from_path' => __('redirects.duplicate')]);
        }

        if ($data['from_path'] === $data['to_path']) {
            throw ValidationException::withMessages(['to_path' => __('redirects.same_path')]);
        }

        return $data;
    }
}
