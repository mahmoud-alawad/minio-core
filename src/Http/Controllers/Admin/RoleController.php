<?php

namespace Minio\Http\Controllers\Admin;

use Minio\Models\Permission;
use Minio\Models\Role;

class RoleController extends AdminController
{
    protected string $model = Role::class;

    protected string $title = 'admin.roles.title';

    protected string $routeName = 'admin.roles';

    protected ?string $permissionBase = 'roles';

    protected array $columns = [
        'name' => [
            'label' => 'admin.roles.name',
            'searchable' => true,
            'sortable' => true,
        ],

        'slug' => [
            'label' => 'admin.roles.slug',
            'searchable' => true,
            'sortable' => true,
        ],

        'is_system' => [
            'label' => 'admin.roles.is_system',
            'type' => 'boolean',
            'sortable' => true,
            'filterable' => true,
            'filter' => ['type' => 'boolean'],
        ],

        'created_at' => [
            'label' => 'admin.roles.created_at',
            'type' => 'date',
            'sortable' => true,
        ],
    ];

    protected array $fields = [
        'name' => [
            'type' => 'text',
            'label' => 'admin.roles.name',
            'placeholder' => 'admin.roles.placeholders.name',

            'rules' => [
                'required',
                'string',
                'max:255',
            ],
        ],

        'slug' => [
            'type' => 'text',
            'label' => 'admin.roles.slug',
            'placeholder' => 'admin.roles.placeholders.slug',

            'rules' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
            ],
        ],

        'description' => [
            'type' => 'textarea',
            'label' => 'admin.roles.description',
            'placeholder' => 'admin.roles.placeholders.description',
            'rows' => 5,

            'rules' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ],

        'permissions' => [
            'type' => 'relationship-checkboxes',

            'tab' => 'admin.roles.permissions',

            'label' => 'admin.roles.permissions',

            'description' => 'admin.roles.permissions_description',

            'relation' => 'permissions',

            'model' => Permission::class,

            'value' => 'id',

            /*
             * Permission name is translated.
             * The relationship component must resolve
             * the current locale through HasTranslations.
             */
            'label_column' => 'name',

            /*
             * Permissions are grouped by their translated
             * group value.
             */
            'group_by' => 'group',

            'searchable' => true,

            'columns' => 2,

            'rules' => [
                'nullable',
                'array',
            ],

            'item_rules' => [
                'integer',
                'exists:permissions,id',
            ],
        ],

        'is_system' => [
            'type' => 'toggle',

            'label' => 'admin.roles.is_system',

            'description' => 'admin.roles.is_system_description',

            'default' => false,

            'rules' => [
                'boolean',
            ],
        ],
    ];
}
