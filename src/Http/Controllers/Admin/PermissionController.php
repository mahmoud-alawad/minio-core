<?php

namespace Minio\Http\Controllers\Admin;

use Minio\Models\Permission;

class PermissionController extends AdminController
{
    protected string $model = Permission::class;

    protected string $title = 'admin.permissions.title';

    protected string $routeName = 'admin.permissions';

    protected ?string $permissionBase = 'permissions';

    protected array $columns = [
        'name' => [
            'label' => 'admin.permissions.name',
            'searchable' => true,
            'sortable' => true,
        ],

        'slug' => [
            'label' => 'admin.permissions.slug',
            'searchable' => true,
            'sortable' => true,
        ],

        'group' => [
            'label' => 'admin.permissions.group',
            'searchable' => true,
            'sortable' => true,
        ],

        'is_system' => [
            'label' => 'admin.permissions.is_system',
            'type' => 'boolean',
            'sortable' => true,
            'filterable' => true,
            'filter' => ['type' => 'boolean'],
        ],

        'created_at' => [
            'label' => 'admin.permissions.created_at',
            'type' => 'date',
            'sortable' => true,
        ],
    ];

    protected array $fields = [
        'name' => [
            'type' => 'text',
            'label' => 'admin.permissions.name',
            'placeholder' => 'admin.permissions.placeholders.name',

            'rules' => [
                'required',
                'string',
                'max:255',
            ],
        ],

        'slug' => [
            'type' => 'text',
            'label' => 'admin.permissions.slug',
            'placeholder' => 'admin.permissions.placeholders.slug',

            'rules' => [
                'required',
                'string',
                'max:255',
            ],
        ],

        'group' => [
            'type' => 'text',
            'label' => 'admin.permissions.group',
            'placeholder' => 'admin.permissions.placeholders.group',

            'rules' => [
                'nullable',
                'string',
                'max:255',
            ],
        ],

        'description' => [
            'type' => 'textarea',
            'label' => 'admin.permissions.description',
            'placeholder' => 'admin.permissions.placeholders.description',
            'rows' => 5,

            'rules' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ],

        'is_system' => [
            'type' => 'toggle',
            'label' => 'admin.permissions.is_system',
            'description' => 'admin.permissions.is_system_description',

            'rules' => [
                'boolean',
            ],

            'default' => false,
        ],
    ];
}
