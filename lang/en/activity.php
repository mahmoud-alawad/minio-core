<?php

return [
    'title' => 'Activity log',

    'fields' => [
        'created_at' => 'When',
        'user' => 'User',
        'action' => 'Action',
        'subject_type' => 'Resource',
        'subject' => 'Item',
        'ip_address' => 'IP address',
    ],

    'actions' => [
        'created' => 'Created',
        'updated' => 'Updated',
        'deleted' => 'Deleted',
        'restored' => 'Restored',
    ],
];
