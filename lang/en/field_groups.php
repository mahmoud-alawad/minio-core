<?php

return [

    'title' => 'Custom fields',

    'description' =>
    'Create custom field groups and assign them to every page or to a specific page.',

    'create' =>
    'New field group',

    'edit' =>
    'Edit field group',

    'fields' => [

        'title' =>
        'Title',

        'key' =>
        'Key',

        'description' =>
        'Description',

        'model' =>
        'Model',

        'location_type' =>
        'Applies to',

        'location_id' =>
        'Specific page',

        'created_at' =>
        'Created at',
    ],

    'placeholders' => [

        'title' =>
        'E.g. Contact fields',

        'key' =>
        'contact_fields',

        'description' =>
        'What this field group is for...',
    ],

    'descriptions' => [

        'key' =>
        'Unique identifier used to store the values. Lowercase letters, numbers and underscores only.',

        'location_id' =>
        'Required only when "Applies to" is set to "A specific page".',
    ],

    'location' => [

        'all' =>
        'Every page',

        'record' =>
        'A specific page',
    ],

    'models' => [

        'pages' =>
        'Pages',
    ],

    'created' =>
    'Field group created successfully.',

    'updated' =>
    'Field group updated successfully.',

    'deleted' =>
    'Field group deleted successfully.',

    'confirm_delete' =>
    'Are you sure you want to delete this field group? All of its fields will be deleted too.',

    'empty' =>
    'No field groups found.',

    'search' =>
    'Search field group...',

    /*
    |--------------------------------------------------------------------------
    | Fields (nested under a field group)
    |--------------------------------------------------------------------------
    */

    'field' => [

        'title' =>
        'Fields',

        'add' =>
        'Add field',

        'create' =>
        'New field',

        'edit' =>
        'Edit field',

        'empty' =>
        'No fields in this group.',

        'fields' => [

            'name' =>
            'Name (key)',

            'label' =>
            'Label',

            'type' =>
            'Type',

            'placeholder' =>
            'Placeholder',

            'description' =>
            'Description',

            'options' =>
            'Options',

            'required' =>
            'Required',

            'translatable' =>
            'Translatable',

            'width' =>
            'Width',
        ],

        'placeholders' => [

            'name' =>
            'hero_title',

            'label' =>
            'Hero title',

            'options' =>
            "value|Label\nother_value|Other label",
        ],

        'descriptions' => [

            'name' =>
            'Key used to store the value. Lowercase letters, numbers and underscores only.',

            'options' =>
            'Only used by the "Select" type. One option per line, format value|Label.',

            'translatable' =>
            'When enabled, the field holds a different value per site language.',

            'width' =>
            'Field width in the form (100% = full row).',
        ],

        'types' => [

            'text' =>
            'Text',

            'textarea' =>
            'Textarea',

            'number' =>
            'Number',

            'email' =>
            'Email',

            'url' =>
            'URL',

            'date' =>
            'Date',

            'datetime' =>
            'Date and time',

            'select' =>
            'Select',

            'toggle' =>
            'Toggle',

            'image' =>
            'Image',

            'rich_text' =>
            'Rich text',
        ],

        'created' =>
        'Field created successfully.',

        'updated' =>
        'Field updated successfully.',

        'deleted' =>
        'Field deleted successfully.',

        'confirm_delete' =>
        'Are you sure you want to delete this field?',
    ],

];
