<?php

namespace Minio\Http\Controllers\Admin;

use Minio\Models\ActivityLog;

/**
 * The audit trail: a read-only, newest-first list of what was created,
 * updated and deleted through the admin panel, and by whom.
 */
class ActivityController extends AdminController
{
    protected string $model = ActivityLog::class;

    protected string $title = 'activity.title';

    protected string $routeName = 'admin.activity';

    protected ?string $permissionBase = 'activity';

    protected bool $readOnly = true;

    protected array $columns = [
        'created_at' => [
            'label' => 'activity.fields.created_at',
            'type' => 'datetime',
            'sortable' => true,
        ],

        'user_name' => [
            'label' => 'activity.fields.user',
        ],

        'action' => [
            'label' => 'activity.fields.action',
            'sortable' => true,
            'filterable' => true,
            'filter' => [
                'type' => 'select',
                'options' => [
                    'created' => 'activity.actions.created',
                    'updated' => 'activity.actions.updated',
                    'deleted' => 'activity.actions.deleted',
                    'restored' => 'activity.actions.restored',
                ],
            ],
        ],

        'subject_type' => [
            'label' => 'activity.fields.subject_type',
            'searchable' => true,
            'sortable' => true,
        ],

        'subject_label' => [
            'label' => 'activity.fields.subject',
            'searchable' => true,
        ],

        'ip_address' => [
            'label' => 'activity.fields.ip_address',
        ],
    ];

    protected array $fields = [];
}
