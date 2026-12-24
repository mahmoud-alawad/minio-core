<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Email template
    |--------------------------------------------------------------------------
    */

    'title' => 'Email templates',

    'description' => 'Manage the transactional email templates.',

    'create' => 'New template',

    'edit' => 'Edit template',

    'show' => 'Template detail',

    /*
    |--------------------------------------------------------------------------
    | Fields
    |--------------------------------------------------------------------------
    */

    'fields' => [

        'key' => 'Key',

        'description' => 'Description',

        'subject' => 'Subject',

        'body' => 'Body',

        'from_name' => 'From name',

        'active' => 'Active',

        'created_at' => 'Created at',

        'updated_at' => 'Updated at',
    ],

    /*
    |--------------------------------------------------------------------------
    | Placeholders
    |--------------------------------------------------------------------------
    */

    'placeholders' => [

        'key' => 'welcome',

        'description' => 'Internal note (e.g. "Sent on registration")',

        'subject' => 'Welcome {{ $name }}!',

        'body' => '<h1>Message content</h1>',
    ],

    /*
    |--------------------------------------------------------------------------
    | Messages
    |--------------------------------------------------------------------------
    */

    'created' => 'Template created successfully.',

    'updated' => 'Template updated successfully.',

    'deleted' => 'Template deleted successfully.',

    'confirm_delete' => 'Are you sure you want to delete this template?',

    'empty' => 'No templates found.',

    'search' => 'Search template...',

];
