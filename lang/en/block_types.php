<?php

return [

    'title' => 'Block types',

    'description' =>
    'Create reusable block types (Hero, CTA, FAQ...) to insert into the page block builder.',

    'create' =>
    'New block type',

    'edit' =>
    'Edit block type',

    'fields' => [

        'name' =>
        'Name',

        'key' =>
        'Key',

        'description' =>
        'Description',

        'created_at' =>
        'Created at',
    ],

    'placeholders' => [

        'name' =>
        'E.g. Hero',

        'key' =>
        'hero',

        'description' =>
        'What this block is for...',
    ],

    'descriptions' => [

        'key' =>
        'Unique identifier stored in the page content. Lowercase letters, numbers and underscores only.',
    ],

    'created' =>
    'Block type created successfully.',

    'updated' =>
    'Block type updated successfully.',

    'deleted' =>
    'Block type deleted successfully.',

    'confirm_delete' =>
    'Are you sure you want to delete this block type? All of its fields will be deleted too.',

    'empty' =>
    'No block types found.',

    'search' =>
    'Search block type...',

    /*
    |--------------------------------------------------------------------------
    | Fields (nested under a block type)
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
        'No fields in this block type.',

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
            'title',

            'label' =>
            'Title',

            'options' =>
            "value|Label\nother_value|Other label",
        ],

        'descriptions' => [

            'name' =>
            'Key used to store the value. Lowercase letters, numbers and underscores only.',

            'options' =>
            'Only used by the "Select" type. One option per line, format value|Label.',

            'translatable' =>
            'When enabled, the field holds a different value per site language. Not available for the "Image" type.',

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
