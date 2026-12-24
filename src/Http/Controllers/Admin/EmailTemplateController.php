<?php

namespace Minio\Http\Controllers\Admin;

use Minio\Models\EmailTemplate;

class EmailTemplateController extends AdminController
{
    protected string $model = EmailTemplate::class;

    protected string $title = 'email_templates.title';

    protected string $routeName = 'admin.email-templates';

    protected ?string $permissionBase = 'email_templates';

    /*
    |--------------------------------------------------------------------------
    | Table
    |--------------------------------------------------------------------------
    */
    protected array $columns = [
        'key' => [
            'label' => 'email_templates.fields.key',
            'searchable' => true,
            'sortable' => true,
        ],

        'subject' => [
            'label' => 'email_templates.fields.subject',
            'searchable' => true,
        ],

        'body' => [
            'label' => 'email_templates.fields.body',
            'type' => 'html',
            'hide_in_table' => true,
        ],

        'active' => [
            'label' => 'email_templates.fields.active',
            'type' => 'boolean',
            'sortable' => true,
            'filterable' => true,
            'filter' => ['type' => 'boolean'],
        ],

        'updated_at' => [
            'label' => 'email_templates.fields.updated_at',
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
        'key' => [
            'type' => 'text',
            'label' => 'email_templates.fields.key',
            'placeholder' => 'email_templates.placeholders.key',
            'rules' => [
                'required',
                'string',
                'max:255',
                'alpha_dash',
            ],
        ],

        'description' => [
            'type' => 'text',
            'label' => 'email_templates.fields.description',
            'placeholder' => 'email_templates.placeholders.description',
            'rules' => [
                'nullable',
                'string',
                'max:255',
            ],
        ],

        'subject' => [
            'type' => 'text',
            'label' => 'email_templates.fields.subject',
            'placeholder' => 'email_templates.placeholders.subject',
            'translatable' => true,
            'locale_rules' => [
                'required',
                'string',
                'max:255',
            ],
        ],

        'body' => [
            'type' => 'textarea',
            'label' => 'email_templates.fields.body',
            'placeholder' => 'email_templates.placeholders.body',
            'translatable' => true,
            'rows' => 12,
            'locale_rules' => [
                'required',
                'string',
            ],
        ],

        'from_name' => [
            'type' => 'text',
            'label' => 'email_templates.fields.from_name',
            'placeholder' => 'email_templates.placeholders.from_name',
            'translatable' => true,
            'locale_rules' => [
                'nullable',
                'string',
                'max:255',
            ],
        ],

        'active' => [
            'type' => 'toggle',
            'label' => 'email_templates.fields.active',
            'default' => true,
            'rules' => [
                'boolean',
            ],
        ],
    ];
}
