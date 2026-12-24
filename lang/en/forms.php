<?php

return [

    'title' => 'Forms',

    'create' => 'New form',

    'edit' => 'Edit form',

    'view_form' => 'View form',

    'fields' => [

        'title' => 'Title',

        'key' => 'Key',

        'description' => 'Description',

        'success_message' => 'Success message',

        'notify_email' => 'Notification email',

        'subject' => 'Email subject',

        'status' => 'Status',

        'submissions' => 'Submissions',

        'created_at' => 'Created at',
    ],

    'placeholders' => [

        'title' => 'e.g. Contact form',

        'key' => 'contact_form',

        'description' => 'What this form is for...',

        'success_message' => 'Thanks, your message has been sent.',

        'notify_email' => 'email@example.com',

        'subject' => 'New form submission: contact_form',
    ],

    'descriptions' => [

        'key' => 'Public URL segment shown to visitors. Lowercase letters, numbers, dashes and underscores only.',

        'success_message' => 'Shown to the visitor after a successful submission. Leave empty to keep the default message.',

        'notify_email' => 'Get an email for every new submission. Separate multiple addresses with commas. The addresses are never shown on the public form.',

        'subject' => 'Subject of the notification email. Leave empty for a default built from the form title.',

        'status' => '"Active" forms are shown on the public site and accept submissions; "draft" forms are hidden.',
    ],

    'status' => [

        'draft' => 'Draft',

        'active' => 'Active',
    ],

    'submissions' => [

        'title' => 'Submissions',

        'show' => 'Submission details',

        'manage' => 'Manage submissions',

        'export' => 'Export CSV',

        'count' => 'submissions',

        'submitted_at' => 'Submitted at',

        'ip' => 'IP address',

        'user_agent' => 'User agent',

        'no_fields' => 'This form has no fields yet.',

        'empty' => 'No submissions yet.',

        'deleted' => 'Submission deleted successfully.',

        'bulk_deleted' => 'Submissions deleted successfully.',
    ],

    'emails' => [

        'subject' => 'New form submission: :title',
    ],

    'public' => [

        'submit' => 'Submit',

        'select' => 'Select...',

        'success' => 'Thank you! Your submission has been received.',
    ],

    'builder' => [
        'title' => 'Form fields',
        'hint' => 'Add the fields now, or later from the form\'s edit page. Conditions and more settings are available after saving.',
        'empty' => 'No fields yet. Pick a common field below or add your own.',
        'quick_add' => 'Quick add',
        'add_field' => 'Add field',
        'untitled' => 'New field',
        'options_hint' => 'One option per line, as value or value|Label.',
        'duplicate_name' => 'Two fields share the same key.',
        'more' => 'More options',
        'less' => 'Fewer options',
        'key_auto' => 'Generated from the label',
        'presets_name' => 'Name',
        'presets_email' => 'Email',
        'presets_phone' => 'Phone',
        'presets_message' => 'Message',
        'presets_consent' => 'Privacy consent',
        'remove' => 'Remove field',
        'required' => 'Required',
    ],

    'field' => [

        'title' => 'Fields',

        'add' => 'Add field',

        'create' => 'New field',

        'edit' => 'Edit field',

        'empty' => 'No fields in this form yet.',
        'tabs' => [

            'details' => 'Details',

            'settings' => 'Settings',

        ],

        'fields' => [

            'name' => 'Name (key)',

            'label' => 'Label',

            'type' => 'Type',

            'placeholder' => 'Placeholder',

            'description' => 'Description',

            'options' => 'Options',

            'required' => 'Required',

            'width' => 'Width',

            'class' => 'CSS class',

            'conditions' => 'Conditions',

        ],

        'placeholders' => [

            'name' => 'last_name',

            'label' => 'Last name',

            'options' => "value|Label\nother_value|Other label",
        ],

        'descriptions' => [

            'name' => 'Key used to submit the value. Lowercase letters, numbers and underscores only.',

            'options' => 'Only used by select, radio and checkbox types. One option per line, format value|Label.',

            'width' => 'Field width in the form (100% = full row).',

            'placeholder' => 'Shown inside the input. Hidden fields send this text as their value.',

            'class' => 'Extra CSS classes added to the field wrapper on the public form.',

            'conditions' => 'Show this field only when the rules below match. Leave empty to always show.',
        ],

        'operators' => [

            'equals' => 'is equal to',

            'not_equals' => 'is not equal to',

            'contains' => 'contains',

            'empty' => 'is empty',

            'not_empty' => 'is not empty',
        ],

        'types' => [

            'text' => 'Text',

            'textarea' => 'Textarea',

            'number' => 'Number',

            'email' => 'Email',

            'url' => 'URL',

            'tel' => 'Phone',

            'date' => 'Date',

            'select' => 'Select',

            'radio' => 'Radio',

            'checkbox' => 'Checkbox',

            'consent' => 'Consent',

            'file' => 'File',

            'hidden' => 'Hidden',
        ],

        'created' => 'Field created successfully.',

        'updated' => 'Field updated successfully.',

        'deleted' => 'Field deleted successfully.',

        'confirm_delete' => 'Are you sure you want to delete this field?',
    ],

];
