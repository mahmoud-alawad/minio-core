<?php

namespace Minio\Http\Controllers\Admin;

use Minio\Models\Role;

class UserController extends AdminController
{
    protected string $model = '';

    protected function model(): string
    {
        return config('auth.providers.users.model', \App\Models\User::class);
    }

    protected string $title = 'admin.users.title';

    protected string $routeName = 'admin.users';

    protected ?string $permissionBase = 'users';

    /*
    |--------------------------------------------------------------------------
    | Table
    |--------------------------------------------------------------------------
    */

    protected array $columns = [
        /*
        |--------------------------------------------------------------------------
        | Account
        |--------------------------------------------------------------------------
        */

        'name' => [
            'label' => 'admin.users.fields.name',
            'searchable' => true,
            'sortable' => true,
        ],

        'email' => [
            'label' => 'admin.users.fields.email',
            'searchable' => true,
            'sortable' => true,
        ],

        'phone' => [
            'label' => 'admin.users.fields.phone',
            'searchable' => true,
            'sortable' => true,
        ],

        /*
        |--------------------------------------------------------------------------
        | Verification
        |--------------------------------------------------------------------------
        */

        'email_verified_at' => [
            'label' => 'admin.users.fields.email_verified_at',
            'type' => 'date',
            'sortable' => true,
        ],

        'phone_verified_at' => [
            'label' => 'admin.users.fields.phone_verified_at',
            'type' => 'date',
            'sortable' => true,
        ],

        /*
        |--------------------------------------------------------------------------
        | Account status
        |--------------------------------------------------------------------------
        */

        'blocked_at' => [
            'label' => 'admin.users.fields.blocked_at',
            'type' => 'date',
            'sortable' => true,
        ],

        /*
        |--------------------------------------------------------------------------
        | System
        |--------------------------------------------------------------------------
        */

        'last_login_at' => [
            'label' => 'admin.users.fields.last_login_at',
            'type' => 'datetime',
            'sortable' => true,
        ],

        'created_at' => [
            'label' => 'admin.users.fields.created_at',
            'type' => 'date',
            'sortable' => true,
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | Form
    |--------------------------------------------------------------------------
    */

    protected array $fields = [

        /*
        |--------------------------------------------------------------------------
        | Account
        |--------------------------------------------------------------------------
        */

        'name' => [
            'type' => 'text',

            'label' => 'admin.users.fields.name',

            'placeholder' => 'admin.users.placeholders.name',

            'rules' => [
                'required',
                'string',
                'max:255',
            ],
        ],

        'email' => [
            'type' => 'email',

            'label' => 'admin.users.fields.email',

            'placeholder' => 'admin.users.placeholders.email',

            'rules' => [
                'required',
                'email',
                'max:255',
            ],
        ],

        'password' => [
            'type' => 'password',

            'label' => 'admin.users.fields.password',

            'placeholder' => 'admin.users.placeholders.password',

            'description' => 'admin.users.descriptions.password',

            'autocomplete' => 'new-password',

            'rules' => [
                'nullable',
                'string',
                'min:8',
            ],
        ],

        'phone' => [
            'type' => 'tel',

            'label' => 'admin.users.fields.phone',

            'placeholder' => 'admin.users.placeholders.phone',

            'rules' => [
                'nullable',
                'string',
                'max:50',
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Verification
        |--------------------------------------------------------------------------
        */

        'email_verified_at' => [
            'type' => 'datetime',

            'label' => 'admin.users.fields.email_verified_at',

            'description' => 'admin.users.descriptions.email_verified_at',

            'sidebar' => true,

            'panel' => 'admin.users.panels.verification',

            'rules' => [
                'nullable',
                'date',
            ],
        ],

        'phone_verified_at' => [
            'type' => 'datetime',

            'label' => 'admin.users.fields.phone_verified_at',

            'description' => 'admin.users.descriptions.phone_verified_at',

            'sidebar' => true,

            'panel' => 'admin.users.panels.verification',

            'rules' => [
                'nullable',
                'date',
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Profile
        |--------------------------------------------------------------------------
        */

        'address' => [
            'type' => 'textarea',

            'label' => 'admin.users.fields.address',

            'placeholder' => 'admin.users.placeholders.address',

            'rows' => 3,

            'rules' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ],

        'locale' => [
            'type' => 'select',

            'label' => 'admin.users.fields.locale',

            'options' => [
                'it' => 'Italiano',
                'en' => 'English',
                'ar' => 'العربية',
            ],

            'rules' => [
                'nullable',
                'string',
                'max:10',
            ],
        ],

        'timezone' => [
            'type' => 'select',

            'label' => 'admin.users.fields.timezone',

            'description' => 'admin.users.descriptions.timezone',

            /*
             * This should preferably be generated
             * dynamically by the UI/controller.
             */
            'options' => [
                'Europe/Rome' => 'Europe/Rome',
                'Europe/London' => 'Europe/London',
                'Europe/Paris' => 'Europe/Paris',
                'Asia/Dubai' => 'Asia/Dubai',
                'UTC' => 'UTC',
            ],

            'rules' => [
                'nullable',
                'timezone',
            ],
        ],

        'notes' => [
            'type' => 'textarea',

            'label' => 'admin.users.fields.notes',

            'placeholder' => 'admin.users.placeholders.notes',

            'rows' => 5,

            'rules' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | Account status
        |--------------------------------------------------------------------------
        */

        'blocked_at' => [
            'type' => 'datetime',

            'label' => 'admin.users.fields.blocked_at',

            'description' => 'admin.users.descriptions.blocked_at',

            'sidebar' => true,

            'panel' => 'admin.users.panels.account_status',

            'rules' => [
                'nullable',
                'date',
            ],
        ],

        /*
        |--------------------------------------------------------------------------
        | System
        |--------------------------------------------------------------------------
        |
        | Read-only informational fields shown in the sidebar. They carry no
        | validation rules, so ValidationService ignores them entirely and they
        | are never written back on save.
        |
        */

        'last_login_at' => [
            'type' => 'datetime',

            'label' => 'admin.users.fields.last_login_at',

            'readonly' => true,

            'sidebar' => true,

            'panel' => 'admin.users.panels.system',
        ],

        'created_at' => [
            'type' => 'datetime',

            'label' => 'admin.users.fields.created_at',

            'readonly' => true,

            'sidebar' => true,

            'panel' => 'admin.users.panels.system',
        ],

        /*
        |--------------------------------------------------------------------------
        | Roles
        |--------------------------------------------------------------------------
        */

        'roles' => [
            'type' => 'relationship-checkboxes',

            'label' => 'admin.users.fields.roles',

            'description' => 'admin.users.fields.roles_description',

            'relation' => 'roles',

            'model' => Role::class,

            'value' => 'id',

            'label_column' => 'name',

            'searchable' => true,

            'columns' => 2,

            'rules' => [
                'nullable',
                'array',
            ],

            'item_rules' => [
                'integer',
                'exists:roles,id',
            ],
        ],
    ];

    /*
    |--------------------------------------------------------------------------
    | Dynamic options
    |--------------------------------------------------------------------------
    */

    protected function viewData(array $data = []): array
    {
        $data = parent::viewData($data);

        /*
         * Timezone options.
         */
        if (isset($data['fields']['timezone'])) {
            $data['fields']['timezone']['options'] = collect(
                timezone_identifiers_list()
            )
                ->mapWithKeys(fn(string $timezone) => [
                    $timezone => $timezone,
                ])
                ->all();
        }

        return $data;
    }
}
