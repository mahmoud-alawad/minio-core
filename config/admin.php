<?php

use Minio\Http\Controllers\Admin\ActivityController;
use Minio\Http\Controllers\Admin\BlockTypeController;
use Minio\Http\Controllers\Admin\EmailTemplateController;
use Minio\Http\Controllers\Admin\FieldGroupController;
use Minio\Http\Controllers\Admin\FormController;
use Minio\Http\Controllers\Admin\MenuController;
use Minio\Http\Controllers\Admin\PageController;
use Minio\Http\Controllers\Admin\PermissionController;
use Minio\Http\Controllers\Admin\RedirectController;
use Minio\Http\Controllers\Admin\RoleController;
use Minio\Http\Controllers\Admin\UserController;
use Minio\Http\Controllers\Admin\WebhookController;
use Minio\Models\Form;
use Minio\Models\Page;
use Minio\Models\Permission;
use Minio\Models\Role;

/*
|--------------------------------------------------------------------------
| Admin panel declaration
|--------------------------------------------------------------------------
|
| This file is the single source of truth for the admin panel's structure.
|
| The "resources" array below is the primary declaration for each standard
| CRUD module. Both the sidebar navigation (config -> "navigation") and the
| dashboard statistics (config -> "dashboard.stats") reference those
| resources by key and inherit their metadata, so a label, permission or
| module toggle lives in exactly one place. Media and mail settings are not
| plain CRUD resources (their routing differs), so they are declared fully
| inline where they appear.
|
| Resource fields:
|
|   'name'       -> route-name suffix (admin.{name}.*)
|   'uri'        -> URL segment under the admin prefix
|   'controller' -> controller class (an AdminController subclass)
|   'permission' -> permission base key ({base}.view/create/update/delete)
|   'module'     -> (optional) config('cms.modules') key gating routes/nav
|   'bulk'       -> (optional, default true) register a bulk-destroy route
|   'label'      -> translation key for the title/nav/dashboard
|   'icon'       -> icon name for the nav/dashboard (icon.blade.php)
|   'route'      -> active-match pattern; defaults to admin.{name}.*
|   'model'      -> model counted on the dashboard card (optional)
|   'manage'     -> translation key for the dashboard card link (optional)
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | CRUD resources
    |--------------------------------------------------------------------------
    */
    'resources' => [

        'users' => [
            'name' => 'users',
            'uri' => 'users',
            'controller' => UserController::class,
            'permission' => 'users',
            'label' => 'admin.users.title',
            'icon' => 'users',
            'model' => null,
            'manage' => 'admin.manage_users',
        ],

        'roles' => [
            'name' => 'roles',
            'uri' => 'roles',
            'controller' => RoleController::class,
            'permission' => 'roles',
            'label' => 'admin.roles.title',
            'icon' => 'star',
            'model' => Role::class,
            'manage' => 'admin.manage_roles',
        ],

        'permissions' => [
            'name' => 'permissions',
            'uri' => 'permissions',
            'controller' => PermissionController::class,
            'permission' => 'permissions',
            'label' => 'admin.permissions.title',
            'icon' => 'shield',
            'model' => Permission::class,
            'manage' => 'admin.manage_permissions',
        ],

        'pages' => [
            'name' => 'pages',
            'uri' => 'pages',
            'controller' => PageController::class,
            'permission' => 'pages',
            'module' => 'pages',
            'label' => 'admin.pages.title',
            'icon' => 'file-text',
            'model' => Page::class,
            'manage' => 'admin.manage_pages',
        ],

        'email_templates' => [
            'name' => 'email-templates',
            'uri' => 'email-templates',
            'controller' => EmailTemplateController::class,
            'permission' => 'email_templates',
            'module' => 'email_templates',
            'label' => 'email_templates.title',
            'icon' => 'mail',
        ],

        'field_groups' => [
            'name' => 'field-groups',
            'uri' => 'field-groups',
            'controller' => FieldGroupController::class,
            'permission' => 'field_groups',
            'module' => 'field_groups',
            'label' => 'field_groups.title',
            'icon' => 'cog',
        ],

        'block_types' => [
            'name' => 'block-types',
            'uri' => 'block-types',
            'controller' => BlockTypeController::class,
            'permission' => 'block_types',
            'module' => 'block_types',
            'label' => 'block_types.title',
            'icon' => 'squares',
        ],

        'menus' => [
            'name' => 'menus',
            'uri' => 'menus',
            'controller' => MenuController::class,
            'permission' => 'menus',
            'module' => 'menus',
            'label' => 'menus.title',
            'icon' => 'list',
        ],

        'activity' => [
            'name' => 'activity',
            'uri' => 'activity',
            'controller' => ActivityController::class,
            'permission' => 'activity',
            'bulk' => false,
            'only' => ['index'],
            'label' => 'activity.title',
            'icon' => 'clock',
        ],

        'redirects' => [
            'name' => 'redirects',
            'uri' => 'redirects',
            'controller' => RedirectController::class,
            'permission' => 'redirects',
            'label' => 'redirects.title',
            'icon' => 'globe',
        ],

        'webhooks' => [
            'name' => 'webhooks',
            'uri' => 'webhooks',
            'controller' => WebhookController::class,
            'permission' => 'webhooks',
            'label' => 'webhooks.title',
            'icon' => 'upload',
        ],

        'forms' => [
            'name' => 'forms',
            'uri' => 'forms',
            'controller' => FormController::class,
            'permission' => 'forms',
            'module' => 'forms',
            'label' => 'forms.title',
            'icon' => 'document',
            'model' => Form::class,
            'manage' => 'forms.submissions.manage',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Collections (no controller, no model)
    |--------------------------------------------------------------------------
    |
    | Declare a content type with just its fields; it gets full admin CRUD,
    | navigation and permissions ("{key}.view|create|update|delete", created by
    | `php artisan minio:sync-collections`). Records are stored in the
    | collection_items table. Fields use the same format as a controller's
    | $fields (translatable fields are not supported here).
    |
    |   'testimonials' => [
    |       'label' => 'Testimonials',
    |       'icon' => 'document',
    |       'fields' => [
    |           'author' => ['type' => 'text', 'label' => 'Author', 'rules' => ['required', 'string']],
    |           'quote' => ['type' => 'textarea', 'label' => 'Quote', 'rules' => ['required', 'string']],
    |       ],
    |   ],
    */
    'collections' => [],

    /*
    |--------------------------------------------------------------------------
    | Navigation sections
    |--------------------------------------------------------------------------
    |
    | Items either reference a CRUD resource by key ("resource" => key) and
    | inherit its metadata, or — for resources with bespoke routing (media,
    | mail settings) — are declared fully inline.
    |
    */
    'navigation' => [

        'content' => [
            'label' => 'admin.sections.content',

            'items' => [
                ['resource' => 'pages'],
                ['resource' => 'email_templates'],

                'media' => [
                    'label' => 'media.title',
                    'icon' => 'landscape',
                    'route' => 'admin.media.*',
                    'url' => 'admin.media.index',
                    'module' => 'media',
                    'permission' => 'media.view',
                ],

                ['resource' => 'menus'],
                ['resource' => 'forms'],
            ],
        ],

        'users' => [
            'label' => 'admin.sections.users',

            'items' => [
                ['resource' => 'users'],
                ['resource' => 'roles'],
                ['resource' => 'permissions'],
            ],
        ],

        'system' => [
            'label' => 'admin.sections.system',

            'items' => [
                ['resource' => 'field_groups'],
                ['resource' => 'block_types'],
                ['resource' => 'redirects'],
                ['resource' => 'webhooks'],
                ['resource' => 'activity'],

                'mail_settings' => [
                    'label' => 'mail_settings.title',
                    'icon' => 'mail',
                    'route' => 'admin.mail-settings.*',
                    'url' => 'admin.mail-settings.edit',
                    'module' => 'mail',
                    'permission' => 'email_templates.update',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Dashboard statistics
    |--------------------------------------------------------------------------
    |
    | Each stat either references a CRUD resource by key (inheriting its
    | label/permission/route) or is declared inline. An optional "model"
    | overrides the counted model and "icon" the card icon.
    |
    */
    'dashboard' => [

        'stats' => [
            ['resource' => 'users', 'icon' => 'users-group'],
            ['resource' => 'pages', 'icon' => 'cube'],
            ['resource' => 'roles'],
            ['resource' => 'permissions'],
            ['resource' => 'forms', 'icon' => 'document'],
        ],
    ],

];
